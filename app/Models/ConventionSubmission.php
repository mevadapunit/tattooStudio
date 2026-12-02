<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConventionSubmission extends Model
{
    use HasFactory;

    protected $table = 'convention_submissions';
    protected $primaryKey = 'iConventionSubmissionId';

    protected $fillable = [
        'vContactPerson',
        'vContactEmail',
        'vPhoneNumber',
        'vEventName',
        'vEventId',
        'vEventLocationName',
        'vStreetAddress',
        'vCity',
        'vState',
        'vZip',
        'vEventBanner',
        'vEventBannerName',
        'dEventStartDate',
        'dEventEndDate',
        'tEventDescription',
        'vFacebook',
        'vInstagram',
        'vWebsite',
        'vEmail',
        'vTickets',
        'tBoothInformation',
        'iNumberOfTattooArtists',
        'iNumberOfVendors',
        'bConsent',
        'eStatus',
        'vRejectReason',
    ];

    public function eventImages()
    {
        return $this->hasMany(ConventionEventImage::class, 'iConventionSubmissionId');
    }

    public function scopePending($query)
    {
        return $query->where('eStatus', 'Pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('eStatus', 'Approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('eStatus', 'Rejected');
    }
}