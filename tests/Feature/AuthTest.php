<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailCodeNotification;
use App\Notifications\LinkNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $phone = ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'name' => 'Pixel 8', 'platform' => 'android'];

    private array $newPhone = ['id' => '0b0e6a3e-4a51-4c0a-9a43-1d3b9c1f2e10', 'name' => 'Galaxy', 'platform' => 'android'];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_register_saves_user_consent_and_device_and_verifies_email_by_code(): void
    {
        $token = $this->postJson('/api/v1/auth/register', [
            'name' => 'Asha', 'email' => 'Asha@Example.com', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'accept_privacy' => true, 'device' => $this->phone,
        ])->assertCreated()->assertJsonPath('data.email_verified', false)->json('token');

        $user = User::firstOrFail();
        $this->assertSame('asha@example.com', $user->email);
        $this->assertSame(1, $user->consents()->count());
        $this->assertSame(1, $user->devices()->count());

        $code = $this->sentCode($user);

        $this->withToken($token)->postJson('/api/v1/auth/email/verify', ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertStatus(422)->assertJsonPath('code', 'invalid_code');
        $this->withToken($token)->postJson('/api/v1/auth/email/verify', ['code' => $code])
            ->assertOk()->assertJsonPath('data.email_verified', true);
    }

    public function test_register_needs_consent_and_uses_the_one_error_shape(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Asha', 'email' => 'a@example.com', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'device' => $this->phone,
        ])->assertStatus(422)->assertJsonStructure(['code', 'message', 'field'])->assertJsonPath('field', 'accept_privacy');
    }

    public function test_a_second_phone_must_give_the_emailed_code(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $login = ['email' => $user->email, 'password' => 'secret123'];

        $this->postJson('/api/v1/auth/login', $login + ['device' => $this->phone])->assertOk();

        $this->postJson('/api/v1/auth/login', $login + ['device' => $this->newPhone])
            ->assertStatus(403)->assertJsonPath('code', 'device_code_required');

        $this->postJson('/api/v1/auth/login', $login + ['device' => $this->newPhone, 'code' => $this->sentCode($user)])
            ->assertOk()->assertJsonStructure(['token']);

        $this->assertSame(2, $user->devices()->count());
    }

    public function test_the_fifth_wrong_password_locks_the_account(): void
    {
        $user = User::factory()->create();
        $bad = ['email' => $user->email, 'password' => 'wrong', 'device' => $this->phone];

        foreach (range(1, 4) as $try) {
            $this->postJson('/api/v1/auth/login', $bad)->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
        }

        $this->postJson('/api/v1/auth/login', $bad)->assertStatus(423)->assertJsonPath('code', 'locked');
    }

    public function test_logout_ends_only_this_token_and_suspended_users_are_blocked(): void
    {
        $user = User::factory()->create();
        $first = $user->createToken('one')->plainTextToken;
        $second = $user->createToken('two')->plainTextToken;

        $this->withToken($first)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($first)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/v1/auth/me')->assertOk();

        $user->forceFill(['status' => 'suspended'])->save();
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/v1/auth/me')->assertStatus(403)->assertJsonPath('code', 'account_suspended');
    }

    public function test_web_panel_signs_in_with_a_session_not_a_token(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $web = ['Referer' => 'http://localhost:5173'];

        $this->withHeaders($web)->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('email', $user->email);
        $this->withHeaders($web)->getJson('/api/v1/auth/me')->assertOk();
        $this->withHeaders($web)->getJson('/api/v1/admin/auth/me')->assertStatus(401)->assertJsonPath('code', 'signed_out');
    }

    public function test_password_reset_changes_password_and_signs_out_every_device(): void
    {
        $user = User::factory()->create();
        $user->createToken('one');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertNoContent();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])->assertNoContent();

        $url = Notification::sent($user, LinkNotification::class)->sole()->url;
        $reset = ['token' => Str::after($url, 'token='), 'password' => 'newsecret123'];
        $this->postJson('/api/v1/auth/reset-password', $reset)->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
        // The link works once.
        $this->postJson('/api/v1/auth/reset-password', $reset)->assertStatus(410)->assertJsonPath('code', 'expired');
    }

    private function sentCode(User $user): string
    {
        return Notification::sent($user, EmailCodeNotification::class)->last()->code;
    }
}
