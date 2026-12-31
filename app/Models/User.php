<?php

namespace App\Models;

use App\Services\AuthCodeService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'timezone', 'language'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable, SoftDeletes;

    protected $attributes = [
        'status' => 'active',
        'timezone' => 'Asia/Kolkata',
        'language' => 'en',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'erase_on' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function consents()
    {
        return $this->hasMany(Consent::class);
    }

    public function customerPlans()
    {
        return $this->hasMany(CustomerPlan::class);
    }

    public function currentPlan()
    {
        return $this->hasOne(CustomerPlan::class)->latestOfMany();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }

    public function supportRequests()
    {
        return $this->hasMany(SupportRequest::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    // The email is verified with a 6-digit code, not a link.
    public function sendEmailVerificationNotification(): void
    {
        app(AuthCodeService::class)->send($this, AuthCodeService::VERIFY_EMAIL);
    }
}
