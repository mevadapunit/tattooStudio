<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The customer's review of a finished tattoo, collected by email: one request per job (an
 * appointment marked done, or a same-day walk-in payment paid in full). The link carries a random
 * token; only its SHA-256 is stored. Only the artist and admins can read reviews.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_reviews')) {
            return;
        }
        Schema::create('customer_reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('artist_id')->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->unsignedBigInteger('appointment_id')->nullable()->unique();
            $table->unsignedBigInteger('payment_id')->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('customer_name');
            $table->string('design_name')->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->string('skip_reason', 40)->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['artist_id', 'requested_at']);
            $table->index(['artist_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_reviews');
    }
};
