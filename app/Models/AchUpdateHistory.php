<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AchUpdateHistory extends Model
{
    protected $table = 'ach_update_history';

    protected $fillable = [
        'user_id',
        'subscription_id',
        'failure_log_id',

        // Old ACH Details
        'old_ach_detail_id',
        'old_account_number',
        'old_routing_number',
        'old_bank_name',
        'old_account_holder_name',
        'old_account_type',
        'old_account_holder_type',
        'old_payment_method_id',

        // New ACH Details
        'new_ach_detail_id',
        'new_account_number',
        'new_routing_number',
        'new_bank_name',
        'new_account_holder_name',
        'new_account_type',
        'new_account_holder_type',
        'new_payment_method_id',

        // Stripe Details
        'stripe_customer_id',
        'setup_intent_id',
        'financial_connections_account_id',

        // Verification
        'verification_url',
        'verification_status',
        'verification_completed_at',
    ];

    protected $casts = [
        'verification_completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function failureLog()
    {
        return $this->belongsTo(SubscriptionFailureLog::class, 'failure_log_id');
    }

    public function oldAch()
    {
        return $this->belongsTo(AchDetail::class, 'old_ach_detail_id');
    }

    public function newAch()
    {
        return $this->belongsTo(AchDetail::class, 'new_ach_detail_id');
    }

    // ============================================================
    // SCOPES
    // ============================================================

    public function scopePending($query)
    {
        return $query->where('verification_status', 'pending');
    }

    public function scopeSucceeded($query)
    {
        return $query->where('verification_status', 'succeeded');
    }

    public function scopeFailed($query)
    {
        return $query->where('verification_status', 'failed');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeBySubscription($query, $subscriptionId)
    {
        return $query->where('subscription_id', $subscriptionId);
    }

    public function scopeByFailureLog($query, $failureLogId)
    {
        return $query->where('failure_log_id', $failureLogId);
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================

    /**
     * Get latest pending verification for a user and subscription
     */
    public static function getLatestPending($userId, $subscriptionId)
    {
        return self::where('user_id', $userId)
            ->where('subscription_id', $subscriptionId)
            ->where('verification_status', 'pending')
            ->latest('id')
            ->first();
    }

    /**
     * Check if user has any pending verification
     */
    public static function hasPendingVerification($userId, $subscriptionId)
    {
        return self::where('user_id', $userId)
            ->where('subscription_id', $subscriptionId)
            ->where('verification_status', 'pending')
            ->exists();
    }

    /**
     * Get all pending verifications for a user
     */
    public static function getUserPendingVerifications($userId)
    {
        return self::where('user_id', $userId)
            ->where('verification_status', 'pending')
            ->latest('id')
            ->get();
    }

    /**
     * Mark as succeeded
     */
    public function markAsSucceeded()
    {
        $this->update([
            'verification_status' => 'succeeded',
            'verification_completed_at' => now(),
        ]);
    }

    /**
     * Mark as failed
     */
    public function markAsFailed()
    {
        $this->update([
            'verification_status' => 'failed',
            'verification_completed_at' => now(),
        ]);
    }

    /**
     * Check if verification is complete
     */
    public function isVerified()
    {
        return $this->verification_status === 'succeeded';
    }

    /**
     * Check if verification is pending
     */
    public function isPending()
    {
        return $this->verification_status === 'pending';
    }

    /**
     * Check if verification failed
     */
    public function isFailed()
    {
        return $this->verification_status === 'failed';
    }

    /**
     * Get old ACH masked account number
     */
    public function getOldAccountMaskedAttribute()
    {
        if (!$this->old_account_number) return null;
        return '••••' . substr($this->old_account_number, -4);
    }

    /**
     * Get new ACH masked account number
     */
    public function getNewAccountMaskedAttribute()
    {
        if (!$this->new_account_number) return null;
        return '••••' . substr($this->new_account_number, -4);
    }

    /**
     * Check if ACH was changed
     */
    public function isAchChanged()
    {
        if (!$this->old_ach_detail_id && !$this->new_ach_detail_id) return false;
        return $this->old_ach_detail_id != $this->new_ach_detail_id;
    }

    /**
     * Get change details for display
     */
    public function getChangeDetailsAttribute()
    {
        $old = $this->old_account_number ? '••••' . substr($this->old_account_number, -4) : 'N/A';
        $new = $this->new_account_number ? '••••' . substr($this->new_account_number, -4) : 'N/A';

        return [
            'old' => $old,
            'new' => $new,
            'changed' => $this->isAchChanged(),
            'old_bank' => $this->old_bank_name,
            'new_bank' => $this->new_bank_name,
        ];
    }
}