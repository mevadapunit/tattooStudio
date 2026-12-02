<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Actions;

use App\Domain\PublicSite\Enums\ReviewStatus;
use App\Domain\PublicSite\Mail\AdvertiseDecisionMail;
use App\Models\AdvertiseHere;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Approve or reject an advertise request and email the submitter. Returns whether the email went out. */
final class DecideAdvertiseRequest
{
    public function handle(AdvertiseHere $ad, bool $approve): bool
    {
        $ad->update(['status' => ($approve ? ReviewStatus::Approved : ReviewStatus::Rejected)->value]);
        try {
            Mail::to($ad->email)->send(new AdvertiseDecisionMail((string) $ad->contact_person, $approve));

            return true;
        } catch (\Throwable $e) {
            Log::error('advertise decision mail failed', ['id' => $ad->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
