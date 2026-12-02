<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgreementMailLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_agreement_id',
        'recipient_type',
        'recipient_email',
        'status',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    /**
     * Get the agreement that this log belongs to.
     */
    public function agreement()
    {
        return $this->belongsTo(ArtistAgreement::class, 'artist_agreement_id');
    }
}