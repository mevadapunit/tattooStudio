<?php
// app/Models/AdvertiseHere.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvertiseHere extends Model
{
    protected $table = 'advertise_here';

    protected $fillable = [
        'company_name',
        'contact_person',
        'website',
        'email',
        'phone',
        'description',
        'image',
        'link',
        'status'
    ];
}