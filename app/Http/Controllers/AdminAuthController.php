<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Notifications\LinkNotification;
use App\Services\AccountService;
use App\Services\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function __construct(private AdminAuthService $auth, private AccountService $accounts) {}

    /** Signs a browser in with a session. Clients without one get a token. */
    public function login(Request $request): JsonResponse
    {
        $admin = $this->auth->checkPassword($request->input('email'), $request->input('password'));
        $token = $this->auth->signIn($admin, $request);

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
        $admin = Admin::where('email', strtolower(trim($request->input('email'))))->where('status', 'active')->where('role', Admin::ROLE)->first();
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
