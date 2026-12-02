<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactUs extends Model
{
    use HasFactory;

    // Specify the table name if it's not the plural of the model name
    protected $table = 'contact_us';

    // Specify the primary key if it's not 'id'
    protected $primaryKey = 'iContactUsId';

    // Disable auto-incrementing if your primary key is not auto-incremented
    public $incrementing = true;

    // Disable timestamps if your table doesn't have 'created_at' and 'updated_at' columns
    //public $timestamps = false;

    // Specify the fillable fields
    protected $fillable = [
        'vFullName',
        'vEmail',
        'vPhone',
        'tMessage',
        'eUserType',
    ];
}