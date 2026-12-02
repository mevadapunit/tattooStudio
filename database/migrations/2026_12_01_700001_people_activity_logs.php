<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff actions on people (artists, sales users, artist requests): hold, password changes,
 * "Sign in as", request approvals... Feeds the artist "Activity" tab and the request status.
 * See App\Domain\People\Services\ActivityLog.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('people_activity_logs')) {
            Schema::create('people_activity_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_name', 191)->nullable();
                $table->string('action', 64);
                $table->string('entity', 32);
                $table->unsignedBigInteger('entity_id');
                $table->json('meta')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['entity', 'entity_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('people_activity_logs');
    }
};
