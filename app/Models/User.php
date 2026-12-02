<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'walkin',
        'username',
        'phone',
        'address',
        'address2',
        'country',
        'state',
        'city',
        'zipcode',
        'latitude',
        'longitude',
        'profile_image',
        'banner_image',
        'type',
        'from_type',
        'created_by',
        'coverted_date',
        'note',
        'account_hold',
        'sex',
        'dob',
        'lead_source',
        'other_lead_source',
        'auth_code',
        'auth_code_expires_at',
        'stripe_customer_id',
        'original_email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];


    public function artworks()
    {
        return  $this->hasMany(Artwork::class, 'user_id', 'id');
    }

    public function timeData()
    {
        return  $this->hasOne(TimeTable::class, 'user_id', 'id');
    }

    public function artistData()
    {
        return  $this->hasOne(ArtistData::class, 'artist_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bannerImages()
    {
        return  $this->hasMany(BannerImage::class, 'user_id', 'id');
    }

    public function carousel()
    {
        return  $this->hasMany(carousel::class, 'user_id', 'id');
    }

    public function quotesMade()
    {
        return $this->hasMany(Quote::class, 'user_id');
    }

    public function quotesReceived()
    {
        return $this->hasMany(Quote::class, 'artist_id');
    }

    public function payments()
    {
        return $this->hasMany(PaymentModel::class, 'user_id');
    }

    public function expenses()
    {
        return $this->hasMany(ExpenseModel::class, 'user_id');
    }

    public function leadSource()
    {
        return $this->belongsTo(LeadSource::class, 'lead_source');
    }

    public function generateAuthCode()
    {
        $this->auth_code = Str::random(60);
        $this->auth_code_expires_at = now('America/Los_Angeles')->addMinutes(10);
        $this->save();

        return $this->auth_code;
    }

    public function isAuthCodeValid($code)
    {
        return $this->auth_code === $code &&
            $this->auth_code_expires_at->timezone('America/Los_Angeles') > now('America/Los_Angeles');
    }

    public function appointments() {
        return $this->hasMany(Appointment::class, 'user_id');
    }

    public function quotes() {
        return $this->hasMany(Quote::class, 'user_id', 'id');
    }

    public function conversions()
    {
        return $this->hasMany(CustomerConversion::class, 'user_id');
    }

    public function agreements()
    {
        return $this->hasMany(ArtistAgreement::class, 'artist_id');
    }

    public function latestAgreement()
    {
        return $this->hasOne(ArtistAgreement::class, 'artist_id')->latest();
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class, 'user_id')
            ->where('is_plan_active', 1)
            ->orderBy('created_at', 'desc');
    }


    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

     public function watchedTutorials()
    {
        return $this->hasMany(TutorialWatch::class);
    }

    public function getWatchedCountAttribute()
    {
        return $this->watchedTutorials()
            ->where('is_completed', true)
            ->count();
    }

    public function getTotalTutorialsAttribute()
    {
        return Tutorial::count();
    }

    public function getWatchedProgressAttribute()
    {
        $total = $this->total_tutorials;
        if ($total == 0) return 0;
        return round(($this->watched_count / $total) * 100);
    }

    public function subscriptionFailureLogs()
    {
        return $this->hasMany(SubscriptionFailureLog::class, 'user_id');
    }

    public function subscriptionSuccessLogs()
    {
        return $this->hasMany(SubscriptionSuccessLog::class, 'user_id');
    }
}
