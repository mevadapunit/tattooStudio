<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionAdminLog extends Model
{
    protected $fillable = [
        'user_id',
        'admin_id',
        'old_subscription_id',
        'new_subscription_id',
        'old_plan_id',
        'new_plan_id',
        'old_plan_name',
        'new_plan_name',
        'old_plan_price',
        'new_plan_price',
        'expiry_date',
        'action_type',
        'duration_type',
        'manual_years',
        'notes',
        'status',
    ];

    protected $casts = [
        'old_plan_price' => 'decimal:2',
        'new_plan_price' => 'decimal:2',
        'expiry_date' => 'date',
        'manual_years' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function oldSubscription()
    {
        return $this->belongsTo(Subscription::class, 'old_subscription_id');
    }

    public function newSubscription()
    {
        return $this->belongsTo(Subscription::class, 'new_subscription_id');
    }

    public function oldPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'old_plan_id');
    }

    public function newPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'new_plan_id');
    }
}