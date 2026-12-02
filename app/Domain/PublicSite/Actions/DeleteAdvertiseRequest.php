<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Actions;

use App\Models\AdvertiseHere;
use Illuminate\Support\Facades\Storage;

/** Removes an advertise request and its uploaded image. */
final class DeleteAdvertiseRequest
{
    public function handle(AdvertiseHere $ad): void
    {
        $image = $ad->image;
        $ad->delete();
        if ($image && ! preg_match('#^https?://#', $image)) {
            Storage::disk('public')->delete($image);
        }
    }
}
