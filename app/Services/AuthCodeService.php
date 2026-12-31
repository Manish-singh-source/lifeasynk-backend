<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailCodeNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/** Six-digit codes sent by email. Only the hash is stored. */
class AuthCodeService
{
    public const VERIFY_EMAIL = 'verify_email';

    public const NEW_DEVICE = 'new_device';

    private const MAX_TRIES = 5;

    public function send(User $user, string $purpose): void
    {
        // At most one email a minute for each user and purpose.
        if (! Cache::add($this->key($user, $purpose).':sent', true, 60)) {
            return;
        }

        $code = (string) random_int(100000, 999999);

        Cache::put($this->key($user, $purpose), [
            'hash' => Hash::make($code),
            'tries' => 0,
            'expires_at' => now()->addMinutes(config('lifesync.code_minutes'))->getTimestamp(),
        ], now()->addMinutes(config('lifesync.code_minutes')));

        $user->notify(new EmailCodeNotification($code, $purpose));
    }

    /** True once for a correct code. The code is thrown away after 5 wrong tries. */
    public function check(User $user, string $purpose, string $code): bool
    {
        $key = $this->key($user, $purpose);
        $saved = Cache::get($key);

        if (! $saved) {
            return false;
        }

        if (Hash::check($code, $saved['hash'])) {
            Cache::forget($key);

            return true;
        }

        if (++$saved['tries'] >= self::MAX_TRIES) {
            Cache::forget($key);
        } else {
            Cache::put($key, $saved, max(1, $saved['expires_at'] - now()->getTimestamp()));
        }

        return false;
    }

    private function key(User $user, string $purpose): string
    {
        return "auth_code:{$purpose}:{$user->id}";
    }
}
