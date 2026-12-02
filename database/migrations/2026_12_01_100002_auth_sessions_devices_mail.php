<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * user_sessions: one row per signed-in browser (Settings › Where you're signed in). Rows are written
 *   at sign-in and kept current by the TrackUserSession middleware; revoking one destroys its
 *   Laravel session (file driver) and marks the row revoked.
 * trusted_devices: "Remember me for 30 days" browsers that skip the two-step code.
 * spa_mail_settings: Admin › Settings › Email (SMTP), one row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_sessions')) {
            Schema::create('user_sessions', function (Blueprint $table) {
                $table->string('id', 40)->primary();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('guard', 20);
                $table->string('session_id', 100)->index();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->boolean('remembered')->default(false);
                $table->boolean('login_as')->default(false);
                $table->boolean('studio_admin')->default(false);
                $table->timestamp('created_at')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
            });
        }
        if (! Schema::hasTable('trusted_devices')) {
            Schema::create('trusted_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('token_hash', 64)->unique();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('expires_at')->nullable();
            });
        }
        if (! Schema::hasTable('spa_mail_settings')) {
            Schema::create('spa_mail_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('enabled')->default(false);
                $table->string('host', 191)->nullable();
                $table->unsignedInteger('port')->default(587);
                $table->boolean('secure')->default(false);
                $table->string('username', 191)->nullable();
                $table->text('password')->nullable()->comment('encrypted with Crypt');
                $table->string('from_address', 191)->nullable();
                $table->string('from_name', 191)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('trusted_devices');
        Schema::dropIfExists('spa_mail_settings');
    }
};
