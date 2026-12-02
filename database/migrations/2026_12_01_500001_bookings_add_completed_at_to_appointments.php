<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Tattoo done": when the artist (or front desk) marked the session as finished. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('appointments', 'completed_at')) {
            return;
        }
        Schema::table('appointments', function (Blueprint $table): void {
            $table->timestamp('completed_at')->nullable()->after('reschedule_count');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('completed_at');
        });
    }
};
