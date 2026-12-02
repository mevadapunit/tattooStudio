<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConventionEventImage extends Model
{
    use HasFactory;

    protected $table = 'convention_event_images';
    protected $primaryKey = 'iConventionEventImageId';

    protected $fillable = [
        'iConventionSubmissionId',
        'vImagePath',
        'vImageName',
        'iSortOrder',
    ];

    public function conventionSubmission()
    {
        return $this->belongsTo(ConventionSubmission::class, 'iConventionSubmissionId', 'iConventionSubmissionId');
    }
}