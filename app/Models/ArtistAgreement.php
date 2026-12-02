<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArtistAgreement extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_id',
        'artist_name',
        'artist_email',
        'year_entered',
        'signature_image',
        'agreement_pdf',
        'ip_address',
        'user_agent',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    /**
     * Get the artist that owns the agreement.
     */
    public function artist()
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    /**
     * Get the email logs for this agreement.
     */
    public function emailLogs()
    {
        return $this->hasMany(AgreementMailLog::class, 'artist_agreement_id');
    }
}