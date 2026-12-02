<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'subscription_plan';

    protected $fillable = [
        'name',
        'price',
        'description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function features()
    {
        return $this->belongsToMany(SubscriptionPlanFeature::class, 'subscription_plan_feature_values')
            ->withPivot('is_enabled')
            ->withTimestamps();
    }
}