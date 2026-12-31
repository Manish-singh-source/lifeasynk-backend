<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->timestamp('last_active_at')->nullable()->after('status');
            $table->timestamp('deletion_requested_at')->nullable()->after('last_active_at');
            $table->timestamp('erase_on')->nullable()->after('deletion_requested_at');
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name', 40)->unique();
            $table->unsignedBigInteger('monthly_paise')->nullable();
            $table->unsignedBigInteger('yearly_paise')->nullable();
            $table->json('modules');
            $table->json('limits');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('admin_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('customer_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan_id');
            $table->string('status', 20)->default('trialing');
            $table->string('cycle', 20)->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('renews_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('upgraded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('next')->nullable();
            $table->timestamps();
            $table->foreign('plan_id')->references('id')->on('plans');
            $table->index(['status', 'renews_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('customer_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_ref')->nullable()->index();
            $table->string('invoice_number')->nullable()->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->string('status', 20)->default('paid');
            $table->string('failure_reason')->nullable();
            $table->unsignedBigInteger('refunded_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('admin_id')->constrained()->restrictOnDelete();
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
            $table->timestamp('ends_at');
            $table->timestamps();
        });

        Schema::create('support_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 160);
            $table->string('status', 20)->default('open');
            $table->json('shared')->nullable();
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('support_request_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author');
            $table->string('from', 20);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('admin_id')->constrained()->restrictOnDelete();
            $table->string('title', 80);
            $table->string('message', 500);
            $table->string('plan_id')->nullable();
            $table->unsignedInteger('recipients')->default(0);
            $table->timestamps();
            $table->foreign('plan_id')->references('id')->on('plans')->nullOnDelete();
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
            $table->string('min_version', 20)->default('1.0.0');
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->boolean('done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'done', 'created_at']);
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('amount', 8, 2);
            $table->string('unit', 20);
            $table->string('note', 120)->nullable();
            $table->string('repeat', 20);
            $table->json('weekdays')->nullable();
            $table->unsignedTinyInteger('month_day')->nullable();
            $table->json('times');
            $table->decimal('stock', 10, 2)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });

        Schema::create('medicine_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->string('status', 20);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->unique(['medicine_id', 'due_at']);
            $table->index(['user_id', 'due_at']);
        });

        DB::table('plans')->insert([
            ['id'=>'free','name'=>'Free','monthly_paise'=>0,'yearly_paise'=>0,'modules'=>json_encode([2,22,26,27,28,33]),'limits'=>json_encode(['records'=>10,'familyProfiles'=>1,'storageGb'=>1,'phones'=>1,'aiRequests'=>0]),'status'=>'active','created_at'=>now(),'updated_at'=>now()],
            ['id'=>'personal','name'=>'Personal','monthly_paise'=>19900,'yearly_paise'=>199000,'modules'=>json_encode([2,22,26,27,28,33]),'limits'=>json_encode(['records'=>null,'familyProfiles'=>1,'storageGb'=>10,'phones'=>3,'aiRequests'=>100]),'status'=>'active','created_at'=>now(),'updated_at'=>now()],
            ['id'=>'family','name'=>'Family','monthly_paise'=>39900,'yearly_paise'=>399000,'modules'=>json_encode([2,22,26,27,28,33]),'limits'=>json_encode(['records'=>null,'familyProfiles'=>5,'storageGb'=>50,'phones'=>10,'aiRequests'=>500]),'status'=>'active','created_at'=>now(),'updated_at'=>now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_logs');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('master_list_items');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_requests');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('customer_plans');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('admin_password_reset_tokens');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'last_active_at', 'deletion_requested_at', 'erase_on']);
        });
    }
};
