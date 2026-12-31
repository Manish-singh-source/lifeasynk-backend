<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Times are UTC in dateTime columns (MariaDB gives a TIMESTAMP column its own defaults).
 * Calendar days are "2027-01-31" strings on the customer's own clock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->dateTime('last_active_at')->nullable();
            $table->dateTime('deletion_requested_at')->nullable();
            $table->dateTime('erase_on')->nullable();
            $table->string('quiet_from', 5)->nullable();
            $table->string('quiet_to', 5)->nullable();
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('notifications_seen_at')->nullable();
            $table->dateTime('announcements_seen_at')->nullable();
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->unsignedInteger('session_version')->default(1);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('staff_name')->default('');
            $table->string('target')->default('');
        });

        // One row for each browser signed in to the web panel.
        Schema::create('web_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->dateTime('signed_in_at');
            $table->dateTime('last_active_at');
        });

        // Links sent by email: password reset, email verification and email change. Only the hash is kept.
        Schema::create('email_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('purpose', 20);
            $table->uuid('owner_id');
            $table->string('token_hash', 64)->unique();
            $table->string('email')->nullable();
            $table->dateTime('expires_at');
            $table->index(['owner_id', 'purpose']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 40)->unique();
            $table->unsignedBigInteger('monthly_paise')->nullable();
            $table->unsignedBigInteger('yearly_paise')->nullable();
            $table->json('modules');
            $table->json('limits');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('customer_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan_id', 40);
            $table->string('status', 20);
            $table->string('cycle', 20)->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->dateTime('started_at');
            $table->dateTime('renews_at')->nullable();
            $table->dateTime('trial_ends_at')->nullable();
            $table->dateTime('grace_ends_at')->nullable();
            $table->dateTime('upgraded_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->json('next')->nullable();
            $table->timestamps();
            $table->foreign('plan_id')->references('id')->on('plans');
            $table->index(['status', 'renews_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('plan_id', 40);
            $table->string('provider_ref')->index();
            $table->string('invoice_number', 30)->nullable()->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->string('status', 20);
            $table->string('failure_reason')->nullable();
            $table->timestamps();
            $table->foreign('plan_id')->references('id')->on('plans');
            $table->index(['status', 'created_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('admin_id')->constrained()->restrictOnDelete();
            $table->string('staff_name');
            $table->unsignedBigInteger('amount_paise');
            $table->string('reason', 300);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 20)->unique();
            $table->string('kind', 20);
            $table->unsignedBigInteger('value');
            $table->unsignedInteger('use_limit');
            $table->unsignedInteger('used')->default(0);
            $table->dateTime('ends_at');
            $table->timestamps();
        });

        Schema::create('support_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 160);
            $table->string('status', 20)->default('open');
            $table->json('shared');
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('support_request_id')->constrained()->cascadeOnDelete();
            $table->string('author');
            $table->string('from', 20);
            $table->text('body');
            $table->dateTime('created_at');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 80);
            $table->string('message', 500);
            $table->string('plan_id', 40)->nullable();
            $table->string('audience', 60);
            $table->unsignedInteger('recipients');
            $table->string('staff_name');
            $table->dateTime('sent_at')->index();
        });

        Schema::create('master_list_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kind', 40);
            $table->string('name', 60);
            $table->boolean('hidden')->default(false);
            $table->timestamps();
            $table->unique(['kind', 'name']);
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->json('modules');
            $table->string('min_version', 20);
            $table->timestamps();
        });

        Schema::create('meetings', function (Blueprint $table) {
            $this->owned($table);
            $table->string('title', 120);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('link', 500)->default('');
            $table->text('agenda');
            $table->json('attendees');
            $table->unsignedSmallInteger('remind_minutes')->nullable();
            $table->text('notes');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'starts_at']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $this->owned($table);
            $table->string('title', 120);
            $table->string('due_on', 10)->nullable();
            $table->boolean('done')->default(false);
            $table->dateTime('done_at')->nullable();
            $table->uuid('meeting_id')->nullable()->index();
            $table->timestamps();
            $table->index(['user_id', 'done']);
        });

        Schema::create('medicines', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->decimal('amount', 8, 2);
            $table->string('unit', 20);
            $table->string('note', 120)->default('');
            $table->string('repeat', 20);
            $table->json('weekdays');
            $table->unsignedTinyInteger('month_day')->nullable();
            $table->json('times');
            $table->decimal('stock', 10, 2)->nullable();
            $table->dateTime('scheduled_from');
            $table->timestamps();
            $table->softDeletes();
        });

        // Answers are only ever added. The last one for a dose counts.
        Schema::create('medicine_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('due_at');
            $table->string('status', 20);
            $table->dateTime('answered_at');
            $table->decimal('used', 8, 2)->default(0);
            $table->index(['user_id', 'due_at']);
        });

        Schema::create('bills', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_paise');
            $table->string('due_on', 10);
            $table->unsignedTinyInteger('due_day');
            $table->string('repeat', 20);
            $table->boolean('auto_pay')->default(false);
            $table->string('note', 120)->default('');
            $table->string('paid_on', 10)->nullable();
            $table->unsignedBigInteger('paid_paise')->nullable();
            $table->uuid('next_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('loans', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_paise');
            $table->decimal('rate_percent', 5, 2);
            $table->unsignedSmallInteger('months');
            $table->string('first_due_on', 10);
            $table->unsignedBigInteger('emi_paise')->nullable();
            $table->boolean('auto_pay')->default(false);
            $table->string('note', 120)->default('');
            $table->json('payments');
            $table->json('corrections');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reminders', function (Blueprint $table) {
            $this->owned($table);
            $table->string('title', 120);
            $table->string('note', 300)->default('');
            $table->string('category', 20);
            $table->string('starts_on', 10);
            $table->string('time', 5);
            $table->string('repeat', 20);
            $table->unsignedTinyInteger('every')->default(1);
            $table->boolean('important')->default(false);
            $table->boolean('on')->default(true);
            $table->json('done');
            $table->dateTime('scheduled_from');
            $table->timestamps();
            $table->softDeletes();
        });

        $this->referenceData();
    }

    public function down(): void
    {
        foreach (['reminders', 'loans', 'bills', 'medicine_logs', 'medicines', 'tasks', 'meetings', 'app_settings',
            'master_list_items', 'announcements', 'support_messages', 'support_requests', 'coupons', 'refunds',
            'payments', 'customer_plans', 'plans', 'email_links', 'web_sessions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropColumn(['staff_name', 'target']));
        Schema::table('admins', fn (Blueprint $table) => $table->dropColumn('session_version'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone', 'last_active_at', 'deletion_requested_at',
            'erase_on', 'quiet_from', 'quiet_to', 'failed_attempts', 'locked_until', 'notifications_seen_at', 'announcements_seen_at']));
    }

    /** A record made by one customer. The id can come from the browser. */
    private function owned(Blueprint $table): void
    {
        $table->uuid('id')->primary();
        $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
    }

    /** What the app cannot run without. Prices are samples until they are decided. */
    private function referenceData(): void
    {
        $now = now();
        $modules = config('modules');
        $all = array_keys($modules);
        $free = array_keys(array_filter($modules, fn (array $m) => $m['release'] === 'R1' || $m['essential']));
        $plan = fn (string $id, string $name, int $monthly, int $yearly, array $numbers, ?int $records, int $family, int $storage, int $phones, int $ai) => [
            'id' => $id, 'name' => $name, 'monthly_paise' => $monthly, 'yearly_paise' => $yearly,
            'modules' => json_encode($numbers), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            'limits' => json_encode(['records' => $records, 'familyProfiles' => $family, 'storageGb' => $storage, 'phones' => $phones, 'aiRequests' => $ai]),
        ];

        DB::table('plans')->insert([
            $plan('free', 'Free', 0, 0, $free, 5, 0, 0, 1, 10),
            $plan('personal', 'Personal', 19900, 199000, $all, null, 1, 2, 3, 300),
            $plan('family', 'Family', 39900, 399000, $all, null, 6, 10, 6, 600),
        ]);

        $lists = [
            'expense_categories' => ['Rent', 'Food', 'Shopping', 'Transport', 'Bills', 'Health', 'EMI', 'Education', 'Travel'],
            'document_types' => ['Passport', 'Driving licence', 'Aadhaar', 'PAN', 'Health insurance', 'Vehicle insurance', 'Prescription', 'Warranty card'],
            'exercises' => ['Bench press', 'Seated row', 'Shoulder press', 'Plank', 'Squat', 'Lunge', 'Deadlift', 'Push-up'],
        ];
        foreach ($lists as $kind => $names) {
            foreach ($names as $name) {
                DB::table('master_list_items')->insert(['id' => (string) Str::uuid7(), 'kind' => $kind, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        DB::table('app_settings')->insert([
            'modules' => json_encode(array_map(fn (int $no) => ['no' => $no, 'enabled' => in_array($modules[$no]['release'], ['R1', 'R2'], true)], $all)),
            'min_version' => '1.0.0', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
};
