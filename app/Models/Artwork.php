<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Artwork extends Model
{
    use HasFactory;

    protected $fillable = ['user_id','style_id','placement_id','subject_id','image','title', 'zipcode', 'country','customer_id','is_private','facebook_page_status','facebook_page_post_id','facebook_page_error','instagram_status','instagram_post_id','instagram_error','instagram_mentions','facebook_page_hashtags','facebook_page_mentions'];

    public function user () {
        return  $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function views () {
        return  $this->hasMany(TotalView::class, 'artwork_id', 'id');
    }

    public function likes () {
        return  $this->hasMany(Like::class, 'artwork_id', 'id');
    }

    public function comments () {
        return  $this->hasMany(Comment::class, 'artwork_id', 'id');
    }
    //Define scopes
    public function scopePublic($query)
    {
        return $query->where('is_private', 0);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_private', 1);
    }
    public function style()
    {
        return $this->belongsTo(Style::class, 'style_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function placement()
    {
        return $this->belongsTo(Placement::class, 'placement_id');
    }
    public function artistData()
    {
        return  $this->hasOne(ArtistData::class, 'user_id', 'artist_id');
    }
      public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
