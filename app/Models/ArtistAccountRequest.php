<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArtistAccountRequest extends Model
{
    use HasFactory;

    protected $table = 'artist_account_requests';

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'phone',
        'instagram',
        'shop_address',
        'referred_by',
        'referred_email'
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }
}