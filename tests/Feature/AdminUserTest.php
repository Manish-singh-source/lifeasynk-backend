<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function staffToken(string $role): string
    {
        return Admin::create([
            'name' => $role, 'email' => "{$role}@example.com", 'password' => 'secretpass123',
            'role' => $role, 'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        ])->createToken('admin')->plainTextToken;
    }

    public function test_a_registered_user_appears_in_the_list_and_overview(): void
    {
        User::factory()->create(['name' => 'Asha', 'email' => 'asha@example.com']);
        User::factory()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $token = $this->staffToken('support');

        $this->withToken($token)->getJson('/api/v1/admin/users?search=asha')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'asha@example.com');
        $this->withToken($token)->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('data.total_users', 2);
        $this->withToken($token)->getJson('/api/v1/admin/users?per_page=101')->assertStatus(422);
        $this->withToken($token)->getJson('/api/v1/admin/users/not-a-user')->assertStatus(404);
    }

    public function test_suspend_blocks_the_user_restore_lets_them_back_and_both_are_logged(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $token = $this->staffToken('super');
        $url = "/api/v1/admin/users/{$user->id}/status";
        $login = ['email' => $user->email, 'password' => 'secret123', 'device' => [
            'id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'name' => 'Pixel', 'platform' => 'android',
        ]];

        $this->withToken($token)->putJson($url, ['status' => 'suspended'])->assertStatus(422)->assertJsonPath('field', 'reason');
        $this->withToken($token)->putJson($url, ['status' => 'suspended', 'reason' => 'Misuse'])
            ->assertOk()->assertJsonPath('data.status', 'suspended');
        $this->postJson('/api/v1/auth/login', $login)->assertStatus(403)->assertJsonPath('code', 'account_suspended');

        $this->withToken($token)->putJson($url, ['status' => 'active', 'reason' => 'Cleared'])->assertOk();
        $this->postJson('/api/v1/auth/login', $login)->assertOk();

        $this->assertSame(['user.restored', 'user.suspended'], AuditLog::orderBy('action')->pluck('action')->all());
        $this->withToken($token)->getJson('/api/v1/admin/audit-logs')->assertOk()->assertJsonCount(2, 'data');

        $this->expectException(LogicException::class);
        AuditLog::first()->delete();
    }

    public function test_reset_link_is_emailed_and_logged(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withToken($this->staffToken('support'))->postJson("/api/v1/admin/users/{$user->id}/reset-link")->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.reset_link_sent', 'target_id' => $user->id]);
    }

    public function test_roles_and_customers_are_kept_out(): void
    {
        $finance = $this->staffToken('finance');
        $this->withToken($finance)->getJson('/api/v1/admin/users')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->staffToken('support'))->getJson('/api/v1/admin/audit-logs')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $customer = User::factory()->create()->createToken('one')->plainTextToken;
        $this->withToken($customer)->getJson('/api/v1/admin/users')->assertStatus(401);
    }
}
