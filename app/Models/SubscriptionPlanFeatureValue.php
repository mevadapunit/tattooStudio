<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlanFeatureValue extends Model
{
    use HasFactory;

    protected $table = 'subscription_plan_feature_values';

    protected $fillable = [
        'subscription_plan_id',
        'subscription_plan_feature_id',
        'is_enabled',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function feature()
    {
        return $this->belongsTo(SubscriptionPlanFeature::class, 'subscription_plan_feature_id');
    }
}