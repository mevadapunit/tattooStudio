<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tutorial extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'title_description',
        'link',
        'video_duration',
        'category',
        'video',
        'sort'
    ];

    protected $casts = [
        'sort' => 'integer',
    ];

    public function watches()
    {
        return $this->hasMany(TutorialWatch::class);
    }

    public function isWatchedByUser($userId)
    {
        return $this->watches()
            ->where('user_id', $userId)
            ->where('is_completed', true)
            ->exists();
    }
}