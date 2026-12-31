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
            'last_active_at' => 'immutable_datetime',
            'deletion_requested_at' => 'immutable_datetime',
            'erase_on' => 'immutable_datetime',
            'locked_until' => 'immutable_datetime',
            'notifications_seen_at' => 'immutable_datetime',
            'announcements_seen_at' => 'immutable_datetime',
            'password' => 'hashed',
        ];
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function webSessions()
    {
        return $this->hasMany(WebSession::class);
    }

    public function consents()
    {
        return $this->hasMany(Consent::class);
    }

    public function customerPlan()
    {
        return $this->hasOne(CustomerPlan::class);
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

    public function medicineLogs()
    {
        return $this->hasMany(MedicineLog::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }

    public function supportRequests()
    {
        return $this->hasMany(SupportRequest::class);
    }

    public function moneyEntries()
    {
        return $this->hasMany(MoneyEntry::class);
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function renewals()
    {
        return $this->hasMany(Renewal::class);
    }

    public function policies()
    {
        return $this->hasMany(Policy::class);
    }

    public function premiumPayments()
    {
        return $this->hasMany(PremiumPayment::class);
    }

    public function savings()
    {
        return $this->hasMany(Saving::class);
    }

    public function notes()
    {
        return $this->hasMany(Note::class);
    }

    public function importantDates()
    {
        return $this->hasMany(ImportantDate::class);
    }

    public function learningItems()
    {
        return $this->hasMany(LearningItem::class);
    }

    public function learningNotes()
    {
        return $this->hasMany(LearningNote::class);
    }

    public function goals()
    {
        return $this->hasMany(Goal::class);
    }

    public function habits()
    {
        return $this->hasMany(Habit::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    // The mobile app verifies the email with a 6-digit code. The web panel sends a link instead.
    public function sendEmailVerificationNotification(): void
    {
        app(AuthCodeService::class)->send($this, AuthCodeService::VERIFY_EMAIL);
    }
}
