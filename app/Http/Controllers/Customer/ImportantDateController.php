<?php

namespace App\Http\Controllers\Customer;

use App\Models\ImportantDate;
use App\Services\BillService;
use App\Services\ImportantDateService;
use Illuminate\Http\Request;

class ImportantDateController extends CustomerController
{
    public function __construct(private ImportantDateService $dates, private BillService $bills) {}

    /** The next one first. */
    public function index(Request $request): array
    {
        $today = $this->bills->today($this->user($request));

        return $this->user($request)->importantDates()->get()
            ->map(fn (ImportantDate $d) => $this->dates->toArray($d, $today))
            ->sort(fn (array $a, array $b) => [$a['nextOn'], mb_strtolower($a['name'])] <=> [$b['nextOn'], mb_strtolower($b['name'])])
            ->values()->all();
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $date] = $this->newRecord($request, ImportantDate::class);
        $date ??= $user->importantDates()->create(['id' => $id] + $this->dates->input($user, $request->all()));

        return $this->dates->toArray($date, $this->bills->today($user));
    }

    public function update(Request $request, string $id): array
    {
        $user = $this->user($request);
        $date = $user->importantDates()->findOrFail($id);
        $date->fill($this->dates->input($user, $request->all()))->save();

        return $this->dates->toArray($date, $this->bills->today($user));
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->importantDates()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
