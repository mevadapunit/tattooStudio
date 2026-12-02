<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\DTOs\ArtistProfileData;
use App\Models\ArtistData;
use App\Models\TimeTable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Saves the profile form onto an existing artist (users + artist_data + time_tables). Files are
 * uploaded separately (ArtistFileStore); name, username and email never change here.
 */
final class ArtistProfileWriter
{
    public function save(User $artist, ArtistProfileData $profile): void
    {
        DB::transaction(function () use ($artist, $profile): void {
            $artist->forceFill($profile->userColumns())->save();

            $data = $artist->artistData ?? new ArtistData;
            $data->artist_id = $artist->id;
            $bbpChanged = substr((string) $data->bbp_expiration, 0, 10) !== (string) $profile->bbpExpiration;
            $data->forceFill($profile->artistDataColumns());
            if ($bbpChanged) {
                $data->bbp_reminder_count = 0;
            }
            $this->applyIntroVideo($data, $profile);
            $data->save();

            TimeTable::query()->updateOrCreate(['user_id' => $artist->id], $profile->timetableColumns());
        });
        $artist->unsetRelation('artistData');
    }

    /** LINK stores the URL / embed; UPLOAD keeps an uploaded file (sent to the files endpoint); none clears it. */
    private function applyIntroVideo(ArtistData $data, ArtistProfileData $profile): void
    {
        $wasUpload = $data->introduction_video_type === 'upload' && $data->introduction_video;
        if ($profile->introVideoType === 'UPLOAD' && $wasUpload) {
            return;
        }
        if ($wasUpload) {
            Storage::disk('public')->delete('IntroductionVideos/'.$data->introduction_video);
        }
        $link = $profile->introVideoType === 'LINK';
        $data->introduction_video_type = $link ? 'link' : null;
        $data->introduction_video = $link ? $profile->introVideoLink : null;
    }
}
