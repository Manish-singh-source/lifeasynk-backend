<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Bill;
use App\Services\BillService;
use App\Services\PlanService;
use Illuminate\Http\Request;

class BillController extends CustomerController
{
    public function __construct(private BillService $bills) {}

    public function index(Request $request): array
    {
        $view = Api::choice($request, 'view', ['unpaid', 'due', 'paid']);
        $search = Api::search($request);
        $today = $this->bills->today($this->user($request));
        $rows = $this->user($request)->bills()->get()
            ->map(fn (Bill $b) => $this->bills->toArray($b, $today))
            ->filter(fn (array $b) => $view === 'due' ? in_array($b['status'], ['overdue', 'due_soon'], true) : ($b['status'] === 'paid') === ($view === 'paid'))
            ->filter(fn (array $b) => Api::matches($search, $b['name'], $b['note']))
            ->sort(fn (array $a, array $b) => $view === 'paid'
                ? [$b['paidOn'], $b['dueOn'], mb_strtolower($a['name'])] <=> [$a['paidOn'], $a['dueOn'], mb_strtolower($b['name'])]
                : [$a['dueOn'], mb_strtolower($a['name'])] <=> [$b['dueOn'], mb_strtolower($b['name'])])
            ->values();

        return Api::page($rows, $request);
    }

    public function summary(Request $request): array
    {
        return $this->bills->summary($this->user($request));
    }

    public function store(Request $request, PlanService $plans): array
    {
        $user = $this->user($request);
        [$id, $bill] = $this->newRecord($request, Bill::class);
        if (! $bill) {
            // A repeating bill always has one unpaid entry, so its history does not use up the limit.
            $plans->needRoom($user, $user->bills()->whereNull('paid_on')->count(), 'bills');
            $input = $this->bills->input($request->all());
            $bill = $user->bills()->create(['id' => $id, 'due_day' => (int) substr($input['due_on'], 8)] + $input);
        }

        return $this->bills->toArray($bill, $this->bills->today($user));
    }

    public function update(Request $request, string $id): array
    {
        $bill = $this->unpaidBill($request, $id);
        $input = $this->bills->input($request->all(), $bill->category_id);
        if ($input['due_on'] !== $bill->due_on) {
            $input['due_day'] = (int) substr($input['due_on'], 8);
        }
        $bill->fill($input)->save();

        return $this->bills->toArray($bill, $this->bills->today($this->user($request)));
    }

    /** Ends the bill. Payments already made stay in the history. */
    public function destroy(Request $request, string $id)
    {
        $this->unpaidBill($request, $id)->delete();

        return response()->noContent();
    }

    public function pay(Request $request, string $id): array
    {
        $bill = $this->user($request)->bills()->findOrFail($id);

        return $this->bills->pay($this->user($request), $bill, $request->input('amountPaise'), $request->input('paidOn'));
    }

    public function unpay(Request $request, string $id): array
    {
        return $this->bills->unpay($this->user($request), $this->user($request)->bills()->findOrFail($id));
    }

    private function unpaidBill(Request $request, string $id): Bill
    {
        $bill = $this->user($request)->bills()->findOrFail($id);
        if ($bill->paid_on) {
            throw Api::conflict('paid', 'This bill is already paid. Undo the payment first.');
        }

        return $bill;
    }
}
