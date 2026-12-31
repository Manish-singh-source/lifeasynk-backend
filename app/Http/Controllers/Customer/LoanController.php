<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Loan;
use App\Services\BillService;
use App\Services\LoanService;
use App\Services\PlanService;
use Illuminate\Http\Request;

class LoanController extends CustomerController
{
    public function __construct(private LoanService $loans, private BillService $bills) {}

    public function index(Request $request): array
    {
        $view = Api::choice($request, 'view', ['open', 'due', 'closed']);
        $rows = $this->all($request)
            ->filter(fn (array $l) => $view === 'due' ? in_array($l['status'], ['overdue', 'due_soon'], true) : ($l['status'] === 'closed') === ($view === 'closed'))
            ->sort(fn (array $a, array $b) => [$a['next']['dueOn'] ?? '', mb_strtolower($a['name'])] <=> [$b['next']['dueOn'] ?? '', mb_strtolower($b['name'])])
            ->values();

        return Api::page($rows, $request);
    }

    public function summary(Request $request): array
    {
        $open = $this->all($request)->filter(fn (array $l) => $l['next']);

        return [
            'openCount' => $open->count(),
            'balancePaise' => (int) $open->sum('balancePaise'),
            'monthlyPaise' => (int) $open->sum(fn (array $l) => $l['current']['emiPaise']),
            'overdueCount' => (int) $open->sum('overdueCount'),
            'lastDueOn' => $open->max('lastDueOn'),
        ];
    }

    public function schedule(Request $request, string $id): array
    {
        return $this->loans->scheduleView($this->loan($request, $id), $this->today($request));
    }

    public function store(Request $request, PlanService $plans): array
    {
        $user = $this->user($request);
        [$id, $loan] = $this->newRecord($request, Loan::class);
        if (! $loan) {
            $plans->needRoom($user, $this->loans->openCount($user), 'loans');
            $loan = $user->loans()->make(['id' => $id] + $this->loans->input($request->all()));
            $this->loans->create($loan, $request->input('emisPaid'));
        }

        return $this->loans->toArray($loan, $this->today($request));
    }

    public function update(Request $request, string $id): array
    {
        $loan = $this->loan($request, $id);
        $this->loans->update($loan, $this->loans->input($request->all()));

        return $this->loans->toArray($loan, $this->today($request));
    }

    public function destroy(Request $request, string $id)
    {
        $this->loan($request, $id)->delete();

        return response()->noContent();
    }

    public function pay(Request $request, string $id): array
    {
        return $this->loans->pay($this->loan($request, $id), $request->input('no'), $request->input('paidOn'), $this->today($request));
    }

    public function unpay(Request $request, string $id): array
    {
        return $this->loans->unpay($this->loan($request, $id), $request->input('no'), $this->today($request));
    }

    public function correct(Request $request, string $id): array
    {
        return $this->loans->correct($this->loan($request, $id), $request->all(), $this->today($request));
    }

    private function loan(Request $request, string $id): Loan
    {
        return $this->user($request)->loans()->findOrFail($id);
    }

    private function today(Request $request): string
    {
        return $this->bills->today($this->user($request));
    }

    private function all(Request $request)
    {
        $today = $this->today($request);

        return $this->user($request)->loans()->get()->map(fn (Loan $l) => $this->loans->toArray($l, $today));
    }
}
