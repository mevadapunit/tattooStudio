<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-in security on users (auth agent): two-step login, per-account lockout and the
 * "verify your email" step for accounts created by the new sign-up (older accounts are never asked).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable()->comment('TOTP secret, encrypted with Crypt; null = email codes only');
                $table->timestamp('two_factor_enabled_at')->nullable();
                $table->text('two_factor_backup_codes')->nullable()->comment('JSON list of sha256 hashes, single use');
                $table->unsignedSmallInteger('failed_login_count')->default(0);
                $table->timestamp('locked_until')->nullable();
                $table->boolean('email_verification_pending')->default(false)->comment('New sign-ups must enter the emailed code before signing in');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_enabled_at', 'two_factor_backup_codes', 'failed_login_count', 'locked_until', 'email_verification_pending']);
        });
    }
};
