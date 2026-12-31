<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\LinkNotification;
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

    public function test_the_list_searches_and_counts_customers(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'phone' => '+91 90000 12345']);
        User::factory()->create(['email' => 'ravi@example.com']);
        $token = $this->staffToken('support');

        $this->withToken($token)->getJson('/api/v1/admin/users?q=asha')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.plan.planId', 'free')->assertJsonPath('counts.all', 1);
        $this->withToken($token)->getJson('/api/v1/admin/users?q=9000012345')->assertJsonPath('data.0.email', 'asha@example.com');
        $this->withToken($token)->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('customers', 2);
        $this->withToken($token)->getJson('/api/v1/admin/users/not-a-user')->assertStatus(404)->assertJsonPath('code', 'not_found');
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
            ->assertOk()->assertJsonPath('status', 'suspended');
        $this->postJson('/api/v1/auth/login', $login)->assertStatus(403)->assertJsonPath('code', 'account_suspended');

        $this->withToken($token)->putJson($url, ['status' => 'active', 'reason' => 'Cleared'])->assertOk();
        $this->postJson('/api/v1/auth/login', $login)->assertOk();

        $this->assertSame(['Customer restored', 'Customer suspended'], AuditLog::orderBy('action')->pluck('action')->all());
        $this->withToken($token)->getJson('/api/v1/admin/audit-logs')->assertOk()->assertJsonPath('total', 2);

        $this->expectException(LogicException::class);
        AuditLog::first()->delete();
    }

    public function test_reset_link_is_emailed_and_logged(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withToken($this->staffToken('support'))->postJson("/api/v1/admin/users/{$user->id}/emails", ['type' => 'reset'])->assertNoContent();

        Notification::assertSentTo($user, LinkNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Password reset link sent', 'target' => $user->email]);
    }

    public function test_an_account_is_deleted_only_on_request_and_erased_after_30_days(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $user->tasks()->create(['title' => 'Private']);
        $token = $this->staffToken('super');
        $url = "/api/v1/admin/users/{$user->id}";

        $this->withToken($token)->deleteJson($url, ['reason' => 'They asked'])->assertStatus(409)->assertJsonPath('code', 'no_request');
        $user->forceFill(['deletion_requested_at' => now()])->save();
        $this->withToken($token)->deleteJson($url, ['reason' => 'They asked'])->assertOk()->assertJsonPath('status', 'deleted');

        $this->travel(31)->days();
        $this->artisan('lifesync:erase')->assertSuccessful();

        $this->assertDatabaseMissing('tasks', ['title' => 'Private']);
        $this->assertDatabaseMissing('users', ['email' => 'asha@example.com']);
    }

    public function test_roles_and_customers_are_kept_out(): void
    {
        $finance = $this->staffToken('finance');
        $this->withToken($finance)->getJson('/api/v1/admin/users')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->staffToken('support'))->getJson('/api/v1/admin/audit-logs')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $customer = User::factory()->create()->createToken('one')->plainTextToken;
        $this->withToken($customer)->getJson('/api/v1/admin/users')->assertStatus(401)->assertJsonPath('code', 'signed_out');
    }

    public function test_an_announcement_can_be_sent(): void
    {
        User::factory()->create();

        $this->withToken($this->staffToken('support'))
            ->postJson('/api/v1/admin/announcements', ['title' => 'Hello', 'message' => 'World', 'planId' => null])
            ->assertOk()->assertJsonPath('recipients', 1);
        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_a_customer_in_the_browser_is_asked_to_sign_in_to_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->getJson('/api/v1/admin/overview')->assertStatus(401)->assertJsonPath('code', 'signed_out');
    }
}
