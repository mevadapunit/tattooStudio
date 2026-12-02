<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money: when the aftercare email last went out for a payment (the "Aftercare" step on the payment). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payments', 'aftercare_sent_at')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->timestamp('aftercare_sent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'aftercare_sent_at')) {
            Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('aftercare_sent_at'));
        }
    }
};
