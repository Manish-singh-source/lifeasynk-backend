<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Staff', 'email' => 'staff@example.com', 'password' => 'secretpass123', 'role' => 'super']);
    }

    public function test_the_super_admin_signs_in_with_email_and_password(): void
    {
        $this->admin();
        $login = ['email' => 'staff@example.com', 'password' => 'secretpass123'];

        $token = $this->postJson('/api/v1/admin/auth/login', $login)->assertOk()->assertJsonPath('email', 'staff@example.com')->json('token');
        $this->withToken($token)->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('email', 'staff@example.com');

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
        $admin = $this->admin();
        $bad = ['email' => $admin->email, 'password' => 'wrong'];

        foreach (range(1, 4) as $try) {
            $this->postJson('/api/v1/admin/auth/login', $bad)->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/auth/login', $bad)->assertStatus(423);

        $this->travel(2)->minutes(); // past the per-minute limit, still locked
        $this->postJson('/api/v1/admin/auth/login', ['password' => 'secretpass123'] + $bad)
            ->assertStatus(423)->assertJsonPath('code', 'locked');
    }
}
