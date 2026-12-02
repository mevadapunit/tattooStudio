<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionFailureLog extends Model
{
    protected $fillable = [
        'subscription_id', 'user_id', 'stripe_customer_id', 'stripe_payment_intent_id',
        'plan_name', 'payment_price', 'failure_code', 'failure_reason', 'retry_allowed',
        'attempt_number', 'retry_payment_link', 'retry_token', 'email_sent', 'email_sent_at','ach_payment_method_id',  'setup_intent_id',
        'next_retry_at', 'status',
    ];

    protected $casts = [
        'retry_allowed' => 'boolean',
        'email_sent' => 'boolean',
        'email_sent_at' => 'datetime',
        'next_retry_at' => 'datetime',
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