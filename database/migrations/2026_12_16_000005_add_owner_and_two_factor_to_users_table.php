<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false)->after('is_admin');
            $table->text('app_authentication_secret')->nullable()->after('is_owner');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });

        // Existing admins could do everything; keep it that way until an owner changes their role.
        DB::table('users')->where('is_admin', true)->update(['is_owner' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_owner', 'app_authentication_secret', 'app_authentication_recovery_codes']);
        });
    }
};
