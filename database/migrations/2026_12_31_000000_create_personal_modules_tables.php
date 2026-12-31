<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Income and budget, subscriptions, insurance, savings, notes, important dates, learning, goals and habits. */
return new class extends Migration
{
    private const TABLES = ['money_entries', 'budgets', 'subscriptions', 'renewals', 'policies', 'premium_payments', 'savings',
        'notes', 'important_dates', 'learning_items', 'learning_notes', 'goals', 'habits'];

    /** Modules with a backend now. */
    private const ON = [9, 16, 19, 23, 32, 35];

    /** Modules without a backend yet, so their screens would only show errors. */
    private const OFF = [3, 4, 5, 6, 7, 8, 10, 11, 18, 20, 22, 24, 25, 31, 36, 37];

    public function up(): void
    {
        Schema::table('bills', fn (Blueprint $table) => $table->uuid('category_id')->nullable()->after('note'));

        Schema::create('money_entries', function (Blueprint $table) {
            $this->owned($table);
            $table->string('kind', 10);
            $table->unsignedBigInteger('amount_paise');
            $table->string('category_id', 36);
            $table->string('date', 10);
            $table->string('note', 120)->default('');
            $this->stamps($table);
            $table->index(['user_id', 'date']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('category_id');
            $table->unsignedBigInteger('amount_paise');
            $table->unique(['user_id', 'category_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_paise');
            $table->string('repeat', 10);
            $table->string('next_on', 10);
            $table->unsignedTinyInteger('due_day');
            $table->unsignedTinyInteger('remind_days')->nullable();
            $table->string('note', 120)->default('');
            $table->uuid('category_id')->nullable();
            $table->string('cancelled_on', 10)->nullable();
            $this->stamps($table);
        });

        // A renewal keeps the name and price of its day, and stays when the subscription is deleted.
        Schema::create('renewals', function (Blueprint $table) {
            $this->owned($table);
            $table->uuid('subscription_id');
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_paise');
            $table->uuid('category_id')->nullable();
            $table->string('date', 10);
            $this->stamps($table);
            $table->unique(['subscription_id', 'date']);
        });

        Schema::create('policies', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->string('insurer', 80)->default('');
            $table->string('policy_number', 40)->default('');
            $table->unsignedBigInteger('cover_paise')->nullable();
            $table->unsignedBigInteger('premium_paise');
            $table->string('repeat', 20);
            $table->string('due_on', 10)->nullable();
            $table->unsignedTinyInteger('due_day')->default(0);
            $table->string('ends_on', 10)->nullable();
            $table->string('helpline', 20)->default('');
            $table->text('note');
            $table->uuid('category_id')->nullable();
            $this->stamps($table);
        });

        Schema::create('premium_payments', function (Blueprint $table) {
            $this->owned($table);
            $table->uuid('policy_id')->index();
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_paise');
            $table->uuid('category_id')->nullable();
            $table->string('due_on', 10);
            $table->string('paid_on', 10);
            $table->string('next_on', 10)->nullable();
            $this->stamps($table);
        });

        Schema::create('savings', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->unsignedBigInteger('value_paise');
            $table->unsignedBigInteger('target_paise')->nullable();
            $table->string('matures_on', 10)->nullable();
            $table->unsignedBigInteger('monthly_paise')->nullable();
            $table->unsignedTinyInteger('monthly_day')->nullable();
            $table->string('note', 300)->default('');
            $table->string('value_on', 10);
            $this->stamps($table);
        });

        Schema::create('notes', function (Blueprint $table) {
            $this->owned($table);
            $table->string('kind', 10);
            $table->string('title', 120)->default('');
            $table->mediumText('body');
            $table->string('date', 10)->nullable();
            $table->boolean('pinned')->default(false);
            $this->stamps($table);
        });

        Schema::create('important_dates', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->string('kind', 20);
            $table->unsignedTinyInteger('day');
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('remind_days')->nullable();
            $table->boolean('remind_on_day')->default(false);
            $table->string('note', 300)->default('');
            $this->stamps($table);
        });

        Schema::create('learning_items', function (Blueprint $table) {
            $this->owned($table);
            $table->string('date', 10);
            $table->unsignedTinyInteger('slot');
            $table->string('title', 120);
            $table->string('link', 500)->default('');
            $table->string('note', 300)->default('');
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->dateTime('done_at')->nullable();
            $this->stamps($table);
            $table->index(['user_id', 'date']);
        });

        Schema::create('learning_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('date', 10);
            $table->text('note');
            $table->unique(['user_id', 'date']);
        });

        Schema::create('goals', function (Blueprint $table) {
            $this->owned($table);
            $table->string('title', 120);
            $table->decimal('target', 12, 2)->nullable();
            $table->string('unit', 20)->default('');
            $table->string('due_on', 10)->nullable();
            $table->string('note', 300)->default('');
            $table->decimal('current', 12, 2)->default(0);
            $table->dateTime('done_at')->nullable();
            $this->stamps($table);
        });

        Schema::create('habits', function (Blueprint $table) {
            $this->owned($table);
            $table->string('name', 80);
            $table->json('schedule');
            $table->json('done_on');
            $this->stamps($table);
        });

        $this->switchModules(self::ON, self::OFF);
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('bills', fn (Blueprint $table) => $table->dropColumn('category_id'));
        $this->switchModules(self::OFF, self::ON);
    }

    private function switchModules(array $on, array $off): void
    {
        $settings = DB::table('app_settings')->first();
        if (! $settings) {
            return;
        }
        $modules = array_map(fn (array $m) => [
            'no' => $m['no'],
            'enabled' => in_array($m['no'], $on, true) || (! in_array($m['no'], $off, true) && $m['enabled']),
        ], json_decode($settings->modules, true));

        DB::table('app_settings')->where('id', $settings->id)->update(['modules' => json_encode($modules), 'updated_at' => now()]);
    }

    private function owned(Blueprint $table): void
    {
        $table->uuid('id')->primary();
        $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
    }

    private function stamps(Blueprint $table): void
    {
        $table->timestamps();
        $table->softDeletes();
    }
};
