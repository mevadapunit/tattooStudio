<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_id',
        'referred_firstname',
        'referred_lastname',
        'referred_phone',
        'referred_email',
        'referred_instagram_id',
        'status',
        'credit',
        'referred_user_id',
    ];

    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }
}