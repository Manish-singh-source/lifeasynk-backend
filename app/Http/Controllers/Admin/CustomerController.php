<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Api;
use App\Models\User;
use App\Services\AccountService;
use App\Services\PlanService;
use Illuminate\Http\Request;

/** Account facts only. What a customer records in a module is never part of an admin answer. */
class CustomerController extends AdminController
{
    public function index(Request $request, PlanService $plans): array
    {
        $search = Api::search($request);
        $digits = preg_replace('/[\s+()-]/', '', $search);
        $planId = $request->query('plan');

        $base = User::withTrashed()
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search, $digits) {
                $q->where('email', 'like', '%'.addcslashes($search, '%_\\').'%');
                if (preg_match('/^\d{3,}$/', $digits)) {
                    $q->orWhereRaw("replace(replace(phone, ' ', ''), '+', '') like ?", ["%{$digits}%"]);
                }
            }))
            ->when($planId, fn ($q) => $q->whereHas('customerPlan', fn ($p) => $p->where('plan_id', $planId)));

        $views = [
            'all' => fn ($q) => $q,
            'active' => fn ($q) => $q->where('status', 'active')->whereNull('deletion_requested_at'),
            'suspended' => fn ($q) => $q->where('status', 'suspended'),
            'deletion' => fn ($q) => $q->where('status', '!=', 'deleted')->whereNotNull('deletion_requested_at'),
            'deleted' => fn ($q) => $q->where('status', 'deleted'),
        ];
        $view = $views[$request->query('status', 'all')] ?? $views['all'];

        $page = Api::page($view(clone $base)->latest()->latest('id'), $request, fn (User $u) => $this->view($u, $plans));

        return $page + ['counts' => array_map(fn ($filter) => $filter(clone $base)->count(), $views)];
    }

    public function show(string $id, PlanService $plans): array
    {
        return $this->view($this->customer($id), $plans);
    }

    public function status(Request $request, string $id, PlanService $plans): array
    {
        $user = $this->customer($id);
        $status = $this->oneOf($request->input('status'), ['active', 'suspended'], 'status', 'status');
        $reason = $this->reason($request);
        if ($user->status === 'deleted') {
            throw Api::conflict('deleted', 'This account has been deleted.');
        }
        if ($user->status === $status) {
            throw Api::conflict('no_change', "This account is already {$status}.");
        }
        $user->forceFill(['status' => $status, 'version' => $user->version + 1])->save();
        $this->audit($request, $status === 'suspended' ? 'Customer suspended' : 'Customer restored', $user->email, $reason);

        return $this->view($user, $plans);
    }

    public function email(Request $request, string $id, AccountService $accounts)
    {
        $user = $this->customer($id);
        $type = $this->oneOf($request->input('type'), ['reset', 'verify'], 'email', 'type');
        if ($user->status === 'deleted') {
            throw Api::conflict('deleted', 'This account has been deleted.');
        }
        if ($type === 'verify') {
            if ($user->hasVerifiedEmail()) {
                throw Api::conflict('verified', 'This email is already verified.');
            }
            $accounts->sendVerification($user);
        } else {
            $accounts->sendReset($user);
        }
        $this->audit($request, $type === 'reset' ? 'Password reset link sent' : 'Verification email resent', $user->email);

        return response()->noContent();
    }

    public function destroy(Request $request, string $id, PlanService $plans, AccountService $accounts): array
    {
        $user = $this->customer($id);
        $reason = $this->reason($request);
        if ($user->status === 'deleted') {
            throw Api::conflict('deleted', 'This account has been deleted.');
        }
        if (! $user->deletion_requested_at) {
            throw Api::conflict('no_request', 'Only the customer can ask for deletion. There is no request on this account.');
        }
        $user->forceFill(['status' => 'deleted', 'erase_on' => now()->addDays(30)])->save();
        $accounts->endSessions($user);
        $this->audit($request, 'Customer deleted', $user->email, $reason);

        return $this->view($user, $plans);
    }

    private function customer(string $id): User
    {
        return User::withTrashed()->findOrFail($id);
    }

    private function view(User $u, PlanService $plans): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone,
            'language' => $u->language === 'hi' ? 'Hindi' : 'English', 'status' => $u->status,
            'emailVerified' => $u->hasVerifiedEmail(), 'joinedAt' => Api::iso($u->created_at), 'lastActiveAt' => Api::iso($u->last_active_at),
            'devices' => $u->webSessions()->count() + $u->devices()->count(),
            'deletionRequestedAt' => Api::iso($u->deletion_requested_at), 'eraseOn' => Api::iso($u->erase_on),
            'consentAt' => Api::iso($u->consents()->latest('given_at')->value('given_at')),
            'plan' => $plans->toArray($plans->of($u)),
        ];
    }
}
