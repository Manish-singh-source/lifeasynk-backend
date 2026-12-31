<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin sign-in has no code step. The old key stays for existing accounts, but new ones have none. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->text('two_factor_secret')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->text('two_factor_secret')->nullable(false)->change());
    }
};
