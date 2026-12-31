<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Helpers\Api;
use App\Models\EmailLink;
use App\Models\User;
use App\Models\WebSession;
use App\Notifications\LinkNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/** Passwords, sign-ins on each device, emailed links and the account's own data. */
class AccountService
{
    public const SESSION_KEY = 'web_session';

    private const MAX_TRIES = 5;

    private const LOCK_MINUTES = 15;

    /** How long a link in an email works, in minutes. */
    private const LINK_MINUTES = ['reset' => 60, 'admin_reset' => 60, 'verify' => 1440, 'email' => 1440];

    /** Returns "+91 90000 12345" for an Indian number, or "+" and digits for another country. */
    public function phone(mixed $value): string
    {
        $phone = preg_replace('/[\s()-]/', '', is_string($value) ? $value : '');
        if ($phone === '') {
            throw Api::invalid('Phone number is required.', 'phone');
        }
        if (preg_match('/^(?:\+91|0)?([6-9]\d{4})(\d{5})$/', $phone, $m)) {
            return "+91 {$m[1]} {$m[2]}";
        }
        if (! preg_match('/^\+(?!91|0)\d{8,15}$/', $phone)) {
            throw Api::invalid('Enter a valid phone number.', 'phone');
        }

        return $phone;
    }

    public function newEmail(mixed $value): string
    {
        $email = strtolower(trim(is_string($value) ? $value : ''));
        if ($email === '') {
            throw Api::invalid('Email is required.', 'email');
        }
        if (strlen($email) > 254 || ! preg_match('/^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/', $email)) {
            throw Api::invalid('Enter a valid email address.', 'email');
        }
        if (User::withTrashed()->where('email', $email)->exists()) {
            throw Api::invalid('An account with this email already exists.', 'email');
        }

        return $email;
    }

    public function password(mixed $value): string
    {
        if (! is_string($value) || strlen($value) < 8 || strlen($value) > 128) {
            throw Api::invalid('Use a password of 8 to 128 characters.', 'password');
        }

        return $value;
    }

    /** Runs a password check, and locks the login after too many wrong ones. */
    public function tryPassword(User $user, mixed $password, ApiException $wrong): void
    {
        $locked = new ApiException('locked', 'Too many failed tries. This account is locked for '.self::LOCK_MINUTES.' minutes.', 423);
        if ($user->locked_until?->isFuture()) {
            throw $locked;
        }
        if (! is_string($password) || ! Hash::check($password, $user->password)) {
            $tries = $user->failed_attempts + 1;
            $lock = $tries >= self::MAX_TRIES;
            $user->forceFill([
                'failed_attempts' => $lock ? 0 : $tries,
                'locked_until' => $lock ? now()->addMinutes(self::LOCK_MINUTES) : $user->locked_until,
            ])->save();
            throw $lock ? $locked : $wrong;
        }
        if ($user->failed_attempts || $user->locked_until) {
            $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();
        }
    }

    /** The signed-in customer proves who they are again. */
    public function checkCurrentPassword(User $user, mixed $password): void
    {
        if (! is_string($password) || $password === '') {
            throw Api::invalid('Enter your password.', 'currentPassword');
        }
        $this->tryPassword($user, $password, Api::invalid('This password is not correct.', 'currentPassword'));
    }

    public function toArray(User $user): array
    {
        $newEmail = EmailLink::query()->where('owner_id', $user->id)->where('purpose', 'email')->where('expires_at', '>', now())->value('email');

        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'emailVerified' => $user->hasVerifiedEmail(),
            'newEmail' => $newEmail, 'phone' => (string) $user->phone, 'language' => $user->language === 'hi' ? 'Hindi' : 'English',
            'quietHours' => $user->quiet_from ? ['from' => $user->quiet_from, 'to' => $user->quiet_to] : null,
            'joinedAt' => Api::iso($user->created_at),
            'consentAt' => Api::iso($user->consents()->latest('given_at')->value('given_at')),
            'deletionRequestedAt' => Api::iso($user->deletion_requested_at),
        ];
    }

    // ---- Emailed links ----

    /** A new link replaces the last one. Returns the token, which is never stored. */
    public function makeLink(string $purpose, string $ownerId, ?string $email = null): string
    {
        $token = bin2hex(random_bytes(32));
        $this->dropLinks($ownerId, $purpose);
        EmailLink::create([
            'purpose' => $purpose, 'owner_id' => $ownerId, 'token_hash' => hash('sha256', $token), 'email' => $email,
            'expires_at' => now()->addMinutes(self::LINK_MINUTES[$purpose]),
        ]);

        return $token;
    }

    public function findLink(mixed $token, string ...$purposes): EmailLink
    {
        $link = is_string($token) && $token !== ''
            ? EmailLink::query()->where('token_hash', hash('sha256', $token))->whereIn('purpose', $purposes)->where('expires_at', '>', now())->first()
            : null;

        return $link ?? throw new ApiException('expired', 'This link has expired or was already used. Ask for a new one.', 410);
    }

    public function dropLinks(string $ownerId, string ...$purposes): void
    {
        EmailLink::query()->where('owner_id', $ownerId)->whereIn('purpose', $purposes)->delete();
    }

    public function sendReset(User $user): void
    {
        $url = config('lifesync.web_url').'/app/reset-password?token='.$this->makeLink('reset', $user->id);
        $user->notify(new LinkNotification('Set a new LifeSync password', 'Open this link within 60 minutes to set a new password.', 'Set a new password', $url));
    }

    public function sendVerification(User $user): void
    {
        $url = url('/api/v1/auth/verify-email?token='.$this->makeLink('verify', $user->id));
        $user->notify(new LinkNotification('Verify your LifeSync email', 'Open this link to verify your email.', 'Verify my email', $url));
    }

    /** The old email keeps working until the link sent to the new one is opened. */
    public function sendEmailChange(User $user, string $email): void
    {
        $url = url('/api/v1/auth/verify-email?token='.$this->makeLink('email', $user->id, $email));
        Notification::route('mail', $email)->notify(new LinkNotification('Confirm your new LifeSync email', 'Open this link to use this email with your account.', 'Confirm this email', $url));
        $user->notify(new LinkNotification('A change of your LifeSync email was asked for', "Someone signed in to your account asked to change its email to {$email}. If this was not you, change your password now.", 'Open LifeSync', config('lifesync.web_url').'/app'));
    }

    public function verifyEmail(mixed $token): void
    {
        $link = $this->findLink($token, 'verify', 'email');
        $user = User::findOrFail($link->owner_id);
        if ($link->purpose === 'email') {
            if (User::withTrashed()->where('email', $link->email)->whereKeyNot($user->id)->exists()) {
                $link->delete();
                throw Api::conflict('email_taken', 'Another account now uses this email.');
            }
            $user->email = $link->email;
        }
        $user->forceFill(['email_verified_at' => now()])->save();
        $link->delete();
    }

    public function resetPassword(mixed $token, mixed $password): void
    {
        $link = $this->findLink($token, 'reset');
        $password = $this->password($password);
        $user = User::findOrFail($link->owner_id);
        DB::transaction(function () use ($user, $password) {
            // The link proves who they are, so a lock from failed tries ends too.
            $user->forceFill(['password' => $password, 'failed_attempts' => 0, 'locked_until' => null, 'remember_token' => null])->save();
            $this->endSessions($user);
            $this->dropLinks($user->id, 'reset', 'email');
        });
    }

    // ---- Devices ----

    public function startSession(User $user, Request $request): void
    {
        $agent = (string) $request->userAgent();
        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge', str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Chrome') => 'Chrome', str_contains($agent, 'Safari') => 'Safari', default => 'Another browser',
        };
        $system = match (true) {
            str_contains($agent, 'Android') => 'Android', str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows', str_contains($agent, 'Mac') => 'Mac', str_contains($agent, 'Linux') => 'Linux', default => '',
        };
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $started = $user->webSessions()->create([
            'name' => $system ? "{$browser} on {$system}" : $browser, 'signed_in_at' => now(), 'last_active_at' => now(),
        ]);
        $request->session()->put(self::SESSION_KEY, $started->id);
    }

    /** Signs out this browser. An admin signed in in the same browser stays signed in. */
    public function endCurrentSession(Request $request): void
    {
        WebSession::query()->whereKey($request->session()->get(self::SESSION_KEY))->delete();
        Auth::guard('web')->logout();
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate();
    }

    /** Signs out everywhere, or everywhere but the device that asks. */
    public function endSessions(User $user, ?string $keepSession = null, ?int $keepToken = null): void
    {
        $user->webSessions()->when($keepSession, fn ($q) => $q->whereKeyNot($keepSession))->delete();
        $user->tokens()->when($keepToken, fn ($q) => $q->whereKeyNot($keepToken))->delete();
    }

    /** Every browser and phone that is signed in, the asking one first. */
    public function devices(User $user, ?string $currentSession, ?string $currentDevice): array
    {
        $rows = $user->webSessions()->get()->map(fn (WebSession $s) => [
            'id' => $s->id, 'name' => $s->name, 'signedInAt' => Api::iso($s->signed_in_at),
            'lastActiveAt' => Api::iso($s->last_active_at), 'current' => $s->id === $currentSession,
        ]);
        $tokens = $user->tokens()->get()->keyBy('name');
        $phones = $user->devices()->get()->filter(fn ($d) => $tokens->has($d->device_id))->map(fn ($d) => [
            'id' => $d->id, 'name' => $d->name, 'signedInAt' => Api::iso($tokens[$d->device_id]->created_at),
            'lastActiveAt' => Api::iso($tokens[$d->device_id]->last_used_at ?? $tokens[$d->device_id]->created_at),
            'current' => $d->device_id === $currentDevice,
        ]);

        return $rows->concat($phones)->sortBy([['current', 'desc'], ['lastActiveAt', 'desc']])->values()->all();
    }

    public function signOutDevice(User $user, string $id, ?string $currentSession, ?string $currentDevice): void
    {
        $device = collect($this->devices($user, $currentSession, $currentDevice))->firstWhere('id', $id) ?? throw Api::missing();
        if ($device['current']) {
            throw Api::conflict('this_device', 'Use Sign out to leave this device.');
        }
        $user->webSessions()->whereKey($id)->delete();
        if ($phone = $user->devices()->find($id)) {
            $user->tokens()->where('name', $phone->device_id)->delete();
        }
    }
}
