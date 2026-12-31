<?php

namespace App\Http\Controllers\Customer;

use App\Helpers\Api;
use App\Services\AccountDataService;
use App\Services\AccountService;
use App\Services\BillingService;
use App\Services\PlanService;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** Profile and Settings. It works on every plan. */
class AccountController extends CustomerController
{
    public function __construct(private AccountService $accounts) {}

    public function show(Request $request): array
    {
        return $this->accounts->toArray($this->user($request));
    }

    public function update(Request $request): array
    {
        $name = is_string($request->input('name')) ? trim($request->input('name')) : '';
        if ($name === '' || mb_strlen($name) > 80) {
            throw Api::invalid($name === '' ? 'Full name is required.' : 'Full name can have 80 characters at most.', 'name');
        }
        $user = $this->user($request);
        $user->forceFill(['name' => $name, 'phone' => $this->accounts->phone($request->input('phone'))])->save();

        return $this->accounts->toArray($user);
    }

    public function quietHours(Request $request): array
    {
        $from = $request->input('from');
        $to = $request->input('to');
        if ($from !== null || $to !== null) {
            foreach (['from' => $from, 'to' => $to] as $field => $value) {
                if (! is_string($value) || ! preg_match(Api::TIME, $value)) {
                    throw Api::invalid('Choose a time.', $field);
                }
            }
            if ($from === $to) {
                throw Api::invalid('Choose two different times.', 'to');
            }
        }
        $user = $this->user($request);
        $user->forceFill(['quiet_from' => $from, 'quiet_to' => $to])->save();

        return $this->accounts->toArray($user);
    }

    public function changeEmail(Request $request): array
    {
        $user = $this->user($request);
        $email = $this->accounts->newEmail($request->input('email'));
        $this->accounts->checkCurrentPassword($user, $request->input('currentPassword'));
        $this->accounts->sendEmailChange($user, $email);

        return $this->accounts->toArray($user);
    }

    public function cancelEmailChange(Request $request): array
    {
        $this->accounts->dropLinks($this->user($request)->id, 'email');

        return $this->accounts->toArray($this->user($request));
    }

    public function changePassword(Request $request)
    {
        $user = $this->user($request);
        $password = $this->accounts->password($request->input('password'));
        $this->accounts->checkCurrentPassword($user, $request->input('currentPassword'));
        $user->forceFill(['password' => $password])->save();

        [$session, $token] = $this->current($request);
        $this->accounts->endSessions($user, $session, $token?->getKey());
        $this->accounts->dropLinks($user->id, 'reset', 'email');

        return response()->noContent();
    }

    public function devices(Request $request): array
    {
        [$session, $token] = $this->current($request);

        return $this->accounts->devices($this->user($request), $session, $token?->name);
    }

    public function signOutOthers(Request $request)
    {
        [$session, $token] = $this->current($request);
        $this->accounts->endSessions($this->user($request), $session, $token?->getKey());

        return response()->noContent();
    }

    public function signOutDevice(Request $request, string $id)
    {
        [$session, $token] = $this->current($request);
        $this->accounts->signOutDevice($this->user($request), $id, $session, $token?->name);

        return response()->noContent();
    }

    public function export(Request $request, AccountDataService $data): array
    {
        return $data->export($this->user($request));
    }

    /** Only asks. The admin closes the account, and the data is erased 30 days after that. */
    public function destroy(Request $request, PlanService $plans, BillingService $billing): array
    {
        $user = $this->user($request);
        if ($user->deletion_requested_at) {
            throw Api::conflict('no_change', 'You have already asked us to delete this account.');
        }
        $this->accounts->checkCurrentPassword($user, $request->input('currentPassword'));
        $user->forceFill(['deletion_requested_at' => now()])->save();

        $plan = $plans->of($user);
        if (in_array($plan->status, ['active', 'past_due'], true)) {
            $billing->cancel($plan);
        }

        return $this->accounts->toArray($user);
    }

    public function keep(Request $request): array
    {
        $this->user($request)->forceFill(['deletion_requested_at' => null])->save();

        return $this->accounts->toArray($this->user($request));
    }

    /** @return array{0: ?string, 1: ?PersonalAccessToken} the browser session or the phone's token asking */
    private function current(Request $request): array
    {
        $token = $this->user($request)->currentAccessToken();

        return $token instanceof PersonalAccessToken
            ? [null, $token]
            : [$request->session()->get(AccountService::SESSION_KEY), null];
    }
}
