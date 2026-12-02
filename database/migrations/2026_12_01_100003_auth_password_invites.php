<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Set-password invites for staff-created accounts (/set-password/{token}): only the token's sha256
 * is stored, valid 7 days, single use. See App\Domain\Auth\Services\PasswordInvites.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_invites')) {
            Schema::create('password_invites', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 191)->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_invites');
    }
};
