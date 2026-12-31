<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        $secret = (new Google2FA)->generateSecretKey();
        $admin = Admin::create([
            'name' => 'Staff', 'email' => 'staff@example.com', 'password' => 'secretpass123',
            'role' => 'super', 'two_factor_secret' => $secret,
        ]);

        return [$admin, (new Google2FA)->getCurrentOtp($secret)];
    }

    public function test_staff_sign_in_needs_the_code_and_a_code_works_once(): void
    {
        [, $code] = $this->admin();
        $login = ['email' => 'staff@example.com', 'password' => 'secretpass123', 'code' => $code];

        $token = $this->postJson('/api/v1/admin/auth/login', $login)->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('email', 'staff@example.com');
        $this->postJson('/api/v1/admin/auth/login', $login)->assertStatus(401);

        // A staff token does not work on the customer side.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_customer_token_does_not_open_staff_routes(): void
    {
        $token = User::factory()->create()->createToken('one')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/auth/me')->assertStatus(401);
    }

    public function test_account_locks_after_five_failed_tries(): void
    {
        [$admin, $code] = $this->admin();
        $bad = ['email' => $admin->email, 'password' => 'wrong', 'code' => $code];

        foreach (range(1, 4) as $try) {
            $this->postJson('/api/v1/admin/auth/login', $bad)->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/auth/login', $bad)->assertStatus(423);

        $this->travel(2)->minutes(); // past the per-minute limit, still locked
        $this->postJson('/api/v1/admin/auth/login', ['password' => 'secretpass123'] + $bad)
            ->assertStatus(423)->assertJsonPath('code', 'locked');
    }
}
