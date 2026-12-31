<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Medicine;
use App\Services\MedicineService;
use App\Services\PlanService;
use Illuminate\Http\Request;

class MedicineController extends CustomerController
{
    public function __construct(private MedicineService $medicines) {}

    public function index(Request $request): array
    {
        $user = $this->user($request);
        $search = Api::search($request);
        $logs = $this->medicines->logsOf($user);
        $rows = $user->medicines()->get()
            ->filter(fn (Medicine $m) => Api::matches($search, $m->name, $m->note))
            ->sortBy(fn (Medicine $m) => mb_strtolower($m->name))->values();

        return Api::page($rows, $request, fn (Medicine $m) => $this->medicines->toArray($m, $logs, $user->timezone));
    }

    public function store(Request $request, PlanService $plans): array
    {
        $user = $this->user($request);
        [$id, $medicine] = $this->newRecord($request, Medicine::class);
        if (! $medicine) {
            $plans->needRoom($user, $user->medicines()->count(), 'medicines');
            $medicine = $user->medicines()->create(['id' => $id, 'scheduled_from' => $this->medicines->scheduleStart()] + $this->medicines->input($request->all()));
        }

        return $this->show($request, $medicine);
    }

    public function update(Request $request, string $id): array
    {
        $medicine = $this->user($request)->medicines()->findOrFail($id);
        $schedule = fn (Medicine $m) => [$m->repeat, $m->weekdays, $m->month_day, $m->times];
        $before = $schedule($medicine);
        $medicine->fill($this->medicines->input($request->all()));
        if ($schedule($medicine) !== $before) {
            $medicine->scheduled_from = $this->medicines->scheduleStart();
        }
        $medicine->save();

        return $this->show($request, $medicine);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->medicines()->findOrFail($id)->delete();

        return response()->noContent();
    }

    public function today(Request $request): array
    {
        return $this->medicines->today($this->user($request));
    }

    public function history(Request $request, string $id): array
    {
        return $this->medicines->history($this->user($request), $this->user($request)->medicines()->findOrFail($id));
    }

    public function log(Request $request, string $id): array
    {
        $medicine = $this->user($request)->medicines()->findOrFail($id);

        return $this->medicines->log($this->user($request), $medicine, $request->input('dueAt'), $request->input('status'));
    }

    public function refill(Request $request, string $id): array
    {
        $medicine = $this->user($request)->medicines()->findOrFail($id);
        $amount = Api::halves($request->input('amount'), 'Amount', 'amount', 0.5, 10_000);
        $medicine->stock = min(($medicine->stock ?? 0) + $amount, 10_000);
        $medicine->save();

        return $this->show($request, $medicine);
    }

    private function show(Request $request, Medicine $medicine): array
    {
        $user = $this->user($request);

        return $this->medicines->toArray($medicine, $this->medicines->logsOf($user), $user->timezone);
    }
}
