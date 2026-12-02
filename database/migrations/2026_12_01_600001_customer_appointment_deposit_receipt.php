<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customer portal: a private photo of the deposit receipt, attached before the deposit is submitted. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('appointments', 'deposit_receipt')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->string('deposit_receipt')->nullable()->after('payment_method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('appointments', 'deposit_receipt')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropColumn('deposit_receipt');
            });
        }
    }
};
