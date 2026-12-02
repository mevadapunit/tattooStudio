<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_features', function (Blueprint $table) {
            $table->id();
            $table->string('section'); // USAGE, SCHEDULING, SOFTWARE FEATURES, etc.
            $table->string('name'); // Feature name
            $table->text('note')->nullable(); // Optional note (e.g., "After 6 Payments")
            $table->unsignedInteger('sort_order')->default(0); // For ordering within section
            $table->unsignedInteger('section_order')->default(0); // For ordering sections
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['section', 'section_order', 'sort_order'], 'spf_section_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_features');
    }
};