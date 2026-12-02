<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_feature_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_plan_id');
            $table->unsignedBigInteger('subscription_plan_feature_id');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'subscription_plan_feature_id'], 'spfv_plan_feature_unique');

            $table->foreign('subscription_plan_id', 'spfv_plan_fk')
                ->references('id')->on('subscription_plan')->onDelete('cascade');

            $table->foreign('subscription_plan_feature_id', 'spfv_feature_fk')
                ->references('id')->on('subscription_plan_features')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_feature_values');
    }
};