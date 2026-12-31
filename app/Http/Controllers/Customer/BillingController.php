<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\BillingService;
use App\Services\PlanService;
use Illuminate\Http\Request;

class BillingController extends CustomerController
{
    public function __construct(private BillingService $billing, private PlanService $plans) {}

    public function plan(Request $request): array
    {
        $plan = $this->plans->of($this->user($request));

        return ['plan' => $this->plans->toArray($plan), 'limits' => $plan->plan->limits, 'modules' => $this->plans->modulesOf($plan->plan)];
    }

    /** Plans on sale. Open to anyone. */
    public function plans(): array
    {
        return Plan::query()->where('status', 'active')->orderBy('monthly_paise')->get()->map(fn (Plan $p) => [
            'id' => $p->id, 'name' => $p->name, 'monthlyPaise' => $p->monthly_paise, 'yearlyPaise' => $p->yearly_paise,
            'limits' => $p->limits, 'modules' => $this->plans->modulesOf($p),
        ])->all();
    }

    public function quote(Request $request): array
    {
        $quote = $this->billing->quote($this->plans->of($this->user($request)), $request->query('plan'), $request->query('cycle'));
        $renewal = $quote['pricePaise'];
        unset($quote['pricePaise']);

        return $quote + ['renewalPaise' => $renewal];
    }

    public function checkout(Request $request): array
    {
        $user = $this->user($request);
        $this->billing->checkout($user, $this->plans->of($user), $request->input('planId'), $request->input('cycle'));

        return ['checkoutUrl' => null];
    }

    public function change(Request $request)
    {
        $user = $this->user($request);
        $this->billing->change($user, $this->plans->of($user), $request->input('planId'), $request->input('cycle'));

        return response()->noContent();
    }

    public function cancel(Request $request)
    {
        $this->billing->cancel($this->plans->of($this->user($request)));

        return response()->noContent();
    }

    public function invoices(Request $request): array
    {
        $query = $this->user($request)->payments()->with('plan', 'refunds')->latest()->latest('id');

        return Api::page($query, $request, fn (Payment $p) => [
            'id' => $p->id, 'createdAt' => Api::iso($p->created_at), 'planName' => $p->plan->name, 'amountPaise' => $p->amount_paise,
            'refundedPaise' => (int) $p->refunds->sum('amount_paise'), 'status' => $p->status,
            'failureReason' => $p->failure_reason, 'invoiceNumber' => $p->invoice_number,
        ]);
    }
}
