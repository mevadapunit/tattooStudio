<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money: the artist's own Stripe (Connect Express) account for card payments. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artist_data', function (Blueprint $table): void {
            if (! Schema::hasColumn('artist_data', 'stripe_account_id')) {
                $table->string('stripe_account_id', 64)->nullable();
            }
            if (! Schema::hasColumn('artist_data', 'stripe_charges_enabled')) {
                $table->boolean('stripe_charges_enabled')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('artist_data', function (Blueprint $table): void {
            $table->dropColumn(['stripe_account_id', 'stripe_charges_enabled']);
        });
    }
};
