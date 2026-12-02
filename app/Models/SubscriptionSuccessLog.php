<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionSuccessLog extends Model
{
    protected $fillable = [
        'subscription_id', 'user_id', 'stripe_customer_id', 'stripe_payment_intent_id',
        'plan_name', 'amount_paid', 'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}