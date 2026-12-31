<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Models\Policy;
use App\Models\PremiumPayment;
use App\Services\InsuranceService;
use Illuminate\Http\Request;

class InsuranceController extends CustomerController
{
    public function __construct(private InsuranceService $insurance) {}

    public function index(Request $request): array
    {
        $key = fn (Policy $p) => [$this->insurance->watchedDay($p) ?? '9999', mb_strtolower($p->name)];

        return $this->user($request)->policies()->get()
            ->sort(fn (Policy $a, Policy $b) => $key($a) <=> $key($b))
            ->map($this->insurance->toArray(...))->values()->all();
    }

    public function store(Request $request): array
    {
        $user = $this->user($request);
        [$id, $policy] = $this->newRecord($request, Policy::class);
        if (! $policy) {
            $input = $this->insurance->input($request->all());
            $policy = $user->policies()->create(['id' => $id, 'due_day' => $this->insurance->dueDay($input['due_on'])] + $input);
        }

        return $this->insurance->toArray($policy);
    }

    public function update(Request $request, string $id): array
    {
        $policy = $this->user($request)->policies()->findOrFail($id);
        $input = $this->insurance->input($request->all(), $policy->category_id);
        if ($input['due_on'] !== $policy->due_on) {
            $input['due_day'] = $this->insurance->dueDay($input['due_on']);
        }
        $policy->fill($input)->save();

        return $this->insurance->toArray($policy);
    }

    public function destroy(Request $request, string $id)
    {
        $this->user($request)->policies()->findOrFail($id)->delete();

        return response()->noContent();
    }

    public function pay(Request $request, string $id): array
    {
        $user = $this->user($request);
        $policy = $user->policies()->findOrFail($id);
        [$paymentId] = $this->newRecord($request, PremiumPayment::class);

        return $this->insurance->pay($user, $policy, $paymentId, $request->input('amountPaise'), $request->input('paidOn'));
    }

    public function payments(Request $request): array
    {
        $policy = $request->query('policy');
        $query = $this->user($request)->premiumPayments()->when($policy, fn ($q) => $q->where('policy_id', $policy))
            ->orderByDesc('paid_on')->orderByDesc('created_at');

        return Api::page($query, $request, $this->insurance->paymentArray(...));
    }

    public function destroyPayment(Request $request, string $id)
    {
        $user = $this->user($request);
        $this->insurance->unpay($user, $user->premiumPayments()->findOrFail($id));

        return response()->noContent();
    }
}
