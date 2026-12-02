<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Subscription extends Model
{
    use HasFactory;

    const TIER_STATE_GATE = 'tier_t';
    const TIER_STATE_LIMITED = 'tier_l';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'subscriptions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'subscription_id',
        'user_id',
        'subscription_plan',
        'plan_name',
        'status',
        'payment_option',
        'zell_email',
        'zell_phone',
        'ach_bank_name',
        'ach_type',
        'ach_routing_number',
        'ach_account_number',
        'subscription_date',
        'full_name',
        'acc_hold_type',
        'ref_info',
        'expires_at',
        'stripe_customer_id',
        'ach_payment_method_id',
        'setup_intent_id',
        'is_plan_active',
        'payment_intent_id',
        'ach_detail_id',
        'amount_paid',
        'referral_id',
        'referral_credit_applied',
        'future_payments_stopped',
        'future_payments_stopped_at',
        'verification_url',
        'verification_required',
        'verification_method',
         'tier_state',
         'is_admin_assigned',
    ];

    /**
     * Define the relationship to the User model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Define the relationship to the SubscriptionPlan model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_id', 'id');
    }

    protected $casts = [
        'subscription_date' => 'datetime',
    ];
}
