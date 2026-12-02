<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TravelDestination extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_id',
        'destination_name',
        'address',
        'address_line_2',
        'city',
        'state',
        'country',
        'zip_code',
        'description',
        'start_date',
        'end_date',
        'send_email',
        'show_on_profile',
        'show_on_date',
        'cron_send_email', 
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'send_email' => 'boolean',
        'show_on_profile' => 'boolean'
    ];

    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }
}