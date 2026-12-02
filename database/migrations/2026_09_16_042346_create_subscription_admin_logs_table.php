<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subscription_admin_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // Artist ID
            $table->unsignedBigInteger('admin_id'); // Admin who made the change
            $table->unsignedBigInteger('old_subscription_id')->nullable(); // Previous subscription
            $table->unsignedBigInteger('new_subscription_id')->nullable(); // New subscription
            $table->unsignedBigInteger('old_plan_id')->nullable(); // Old plan ID
            $table->unsignedBigInteger('new_plan_id')->nullable(); // New plan ID
            $table->string('old_plan_name')->nullable();
            $table->string('new_plan_name')->nullable();
            $table->decimal('old_plan_price', 10, 2)->nullable();
            $table->decimal('new_plan_price', 10, 2)->nullable();
            $table->date('expiry_date')->nullable(); // New expiry date
            $table->string('action_type'); // upgrade, downgrade, manual_assign
            $table->string('duration_type'); // auto (from plan), manual_year
            $table->integer('manual_years')->nullable(); // If manual year selected
            $table->text('notes')->nullable(); // Admin notes
            $table->string('status')->default('completed'); // completed, failed
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('admin_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'created_at']);
            $table->index(['admin_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_admin_logs');
    }
};