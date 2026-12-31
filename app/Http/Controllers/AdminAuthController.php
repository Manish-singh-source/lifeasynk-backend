<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Notifications\LinkNotification;
use App\Services\AccountService;
use App\Services\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function __construct(private AdminAuthService $auth, private AccountService $accounts) {}

    /** The password step. With a code in the same call it signs in at once, for clients without a browser. */
    public function login(Request $request): JsonResponse
    {
        $admin = $this->auth->checkPassword($request->input('email'), $request->input('password'));

        if ($request->filled('code')) {
            $token = $this->auth->signIn($admin, $request->input('code'), $request);

            return response()->json($this->summary($admin) + ['token' => $token]);
        }

        $challengeId = Str::random(48);
        Cache::put("admin_challenge:{$challengeId}", $admin->id, now()->addMinutes(10));

        return response()->json(['challengeId' => $challengeId]);
    }

    public function verify(Request $request): JsonResponse
    {
        $key = 'admin_challenge:'.(string) $request->input('challengeId');
        $admin = ($id = Cache::get($key)) ? Admin::find($id) : null;
        if (! $admin) {
            throw new ApiException('expired', 'The code step was open too long. Enter your password again.', 410);
        }
        // A wrong code keeps the challenge, so the next try needs no password.
        $token = $this->auth->signIn($admin, $request->input('code'), $request);
        Cache::forget($key);

        return response()->json($this->summary($admin) + ($token ? ['token' => $token] : []));
    }

    public function me(Request $request): array
    {
        return $this->summary($request->user());
    }

    public function logout(Request $request)
    {
        $this->auth->logout($request);

        return response()->noContent();
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'string', 'max:254']]);
        $admin = Admin::where('email', strtolower(trim($request->input('email'))))->where('status', 'active')->first();
        if ($admin) {
            $url = config('lifesync.admin_url').'/reset-password?token='.$this->accounts->makeLink('admin_reset', $admin->id);
            $admin->notify(new LinkNotification('Set a new LifeSync admin password', 'Open this link within 60 minutes to set a new password.', 'Set a new password', $url));
        }

        return response()->noContent();
    }

    public function resetPassword(Request $request)
    {
        $link = $this->accounts->findLink($request->input('token'), 'admin_reset');
        $password = $this->accounts->password($request->input('password'));
        $this->auth->changePassword(Admin::findOrFail($link->owner_id), $password);
        $this->accounts->dropLinks($link->owner_id, 'admin_reset');

        return response()->noContent();
    }

    private function summary(Admin $admin): array
    {
        return ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email];
    }
}
