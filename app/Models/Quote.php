<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Quote extends Model
{
    //use HasFactory;
    use HasFactory;


    // protected $fillable = ['user_id','artist_id','color','description','size','when_get_tattooed',
    // 'reference_image','budget','availability','front_back_view', "quote_type" ,"isarchive", "provide_price"];

    protected $fillable = ['user_id','artist_id','color','description','size','when_get_tattooed',  'is_consent_used',
    'reference_image','budget','design_name','front_back_view', "quote_type" ,"isarchive", "provide_price","discounted_date","deposit_amount","deposit_required","booking_identifier","estimate_time","status","link_send_status","age_group","difficulty_level"];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }
    public function artistData()
    {
        return  $this->hasOne(ArtistData::class, 'artist_id', 'artist_id');
    }

    public function appointment()
    {
        return $this->hasOne(Appointment::class, 'quote_id');
    }

}
