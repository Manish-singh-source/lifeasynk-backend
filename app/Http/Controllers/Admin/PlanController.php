<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\CustomerPlan;
use App\Models\Plan;
use App\Services\PlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends AdminController
{
    private const MONEY_LIMIT = 10_000_000;

    private const PAID = ['active', 'past_due', 'cancelling'];

    public function index(): array
    {
        return Plan::query()->orderBy('monthly_paise')->get()->map(fn (Plan $p) => $this->view($p))->all();
    }

    /** Creates a plan when there is no id, and changes it when there is one. */
    public function save(Request $request): array
    {
        $id = $request->input('id');
        $plan = $id === null ? new Plan(['id' => 'plan_'.Str::lower(Str::random(8))]) : Plan::findOrFail((string) $id);
        $name = $this->text($request, 'name', 'Name', 40);
        $reason = $this->reason($request);
        $price = fn (string $field, string $label) => $request->input($field) === null ? null : $this->whole($request->input($field), $label, $field, 0, self::MONEY_LIMIT);
        $monthly = $price('monthlyPaise', 'Monthly price in paise');
        $yearly = $price('yearlyPaise', 'Yearly price in paise');

        $all = config('modules');
        $modules = $request->input('modules');
        if (! is_array($modules) || array_filter($modules, fn ($no) => ! is_int($no) || ! isset($all[$no]))) {
            throw Api::invalid('Choose modules from the list.', 'modules');
        }
        // Essential modules are in every plan: safety features are never locked.
        $modules = array_values(array_filter(array_keys($all), fn (int $no) => $all[$no]['essential'] || in_array($no, $modules, true)));

        $status = $this->oneOf($request->input('status'), ['active', 'hidden'], 'status', 'status');
        $records = $request->input('limits.records');
        $limits = [
            'records' => $records === null ? null : $this->whole($records, 'Medicines, bills and loans', 'records', 0, 10_000),
            'familyProfiles' => $this->whole($request->input('limits.familyProfiles'), 'Family profiles', 'familyProfiles', 0, 50),
            'storageGb' => $this->whole($request->input('limits.storageGb'), 'Document storage', 'storageGb', 0, 1000),
            'phones' => $this->whole($request->input('limits.phones'), 'Phones', 'phones', 1, 50),
            'aiRequests' => $this->whole($request->input('limits.aiRequests'), 'AI requests', 'aiRequests', 0, 100_000),
        ];

        if (Plan::query()->whereKeyNot($plan->id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            throw Api::invalid('Another plan already has this name.', 'name');
        }
        if ($plan->id === 'free' && ($monthly !== 0 || $yearly !== 0 || $status !== 'active')) {
            throw Api::invalid('The Free plan must stay free and available.', 'monthlyPaise');
        }
        if ($status === 'active' && ($monthly === null || $yearly === null)) {
            throw Api::invalid('Set both prices before the plan goes on sale, or hide the plan.', 'monthlyPaise');
        }

        $created = ! $plan->exists;
        // Each customer's price is kept on their own plan, so it stays the same.
        $plan->fill(['name' => $name, 'monthly_paise' => $monthly, 'yearly_paise' => $yearly, 'modules' => $modules, 'limits' => $limits, 'status' => $status])->save();
        $this->audit($request, $created ? 'Plan created' : 'Plan changed', $name, $reason);

        return $this->view($plan);
    }

    public function customers(Request $request, PlanService $plans): array
    {
        $view = Api::choice($request, 'view', ['trials', 'renewals', 'past_due', 'cancellations']);
        $statuses = ['trials' => 'trialing', 'renewals' => 'active', 'past_due' => 'past_due', 'cancellations' => 'cancelling'];
        $query = CustomerPlan::with('user', 'plan')
            ->whereHas('user', fn ($q) => $q->withTrashed()->where('status', '!=', 'deleted'))
            ->where(fn ($q) => $q->where('status', $statuses[$view])->when($view === 'cancellations', fn ($q) => $q->orWhereNotNull('cancelled_at')));
        match ($view) {
            'trials' => $query->orderBy('trial_ends_at'),
            'past_due' => $query->orderBy('grace_ends_at'),
            'renewals' => $query->orderBy('renews_at'),
            'cancellations' => $query->orderByDesc('cancelled_at'),
        };

        return Api::page($query->orderBy('id'), $request, fn (CustomerPlan $p) => $plans->toArray($p) + [
            'customerName' => $p->user->name, 'customerEmail' => $p->user->email,
        ]);
    }

    public function extendTrial(Request $request, string $id, PlanService $plans): array
    {
        $plan = CustomerPlan::with('user', 'plan')->findOrFail($id);
        $days = $this->whole($request->input('days'), 'Days', 'days', 1, 30);
        $reason = $this->reason($request);
        if ($plan->status !== 'trialing' || ! $plan->trial_ends_at?->isFuture()) {
            throw Api::conflict('not_on_trial', 'This customer is not on a trial.');
        }
        $plan->trial_ends_at = $plan->trial_ends_at->addDays($days);
        $plan->save();
        $this->audit($request, 'Trial extended', $plan->user->email, "{$days} days. {$reason}");

        return $plans->toArray($plan);
    }

    private function view(Plan $p): array
    {
        $on = CustomerPlan::query()->where('plan_id', $p->id)->get();
        $older = $on->filter(fn (CustomerPlan $c) => in_array($c->status, self::PAID, true)
            && $c->price_paise !== ($c->cycle === 'yearly' ? $p->yearly_paise : $p->monthly_paise));

        return [
            'id' => $p->id, 'name' => $p->name, 'monthlyPaise' => $p->monthly_paise, 'yearlyPaise' => $p->yearly_paise,
            'modules' => $p->modules, 'limits' => $p->limits, 'status' => $p->status,
            'customers' => $on->count(), 'onOlderPrice' => $older->count(),
        ];
    }
}
