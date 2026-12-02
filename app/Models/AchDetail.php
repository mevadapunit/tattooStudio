<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AchDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bank_name',
        'account_type',
        'routing_number',
        'account_number',
        'account_holder_name',
        'account_holder_type',
        'is_primary',
        'reference_info',
        'financial_connections_account_id',
        'verification_method'
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'account_holder_type' => 'string',
        'account_type' => 'string'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'ach_detail_id');
    }

    // Scope to get primary ACH details for a user
    public function scopePrimary($query, $userId)
    {
        return $query->where('user_id', $userId)->where('is_primary', true);
    }

    // Scope to get all ACH details for a user
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId)->orderBy('is_primary', 'desc');
    }
}