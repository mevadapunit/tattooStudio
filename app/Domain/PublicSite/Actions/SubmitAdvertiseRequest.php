<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Actions;

use App\Domain\PublicSite\DTOs\AdvertiseInput;
use App\Domain\PublicSite\Enums\ReviewStatus;
use App\Domain\PublicSite\Services\AdminNotifier;
use App\Domain\PublicSite\Services\SubmissionLimiter;
use App\Mail\AdvertiseAdminMail;
use App\Mail\AdvertiseThankYouMail;
use App\Models\AdvertiseHere;
use Illuminate\Support\Facades\Storage;

/** Admin\AdvertiseController@store: the Pending request (Admin › Advertise), thank-you mail, admin mails, bell. */
final class SubmitAdvertiseRequest
{
    public function __construct(private readonly SubmissionLimiter $limiter, private readonly AdminNotifier $admin) {}

    public function handle(AdvertiseInput $in): AdvertiseHere
    {
        $this->limiter->hit('advertise', $in->email, 3, "You've already sent several advertise requests today. We'll be in touch soon.");

        $path = $in->image->store('advertise_images', 'public');
        try {
            $ad = AdvertiseHere::query()->create([
                'company_name' => $in->companyName,
                'contact_person' => $in->contactPerson,
                'website' => $in->companyWebsite,
                'email' => $in->email,
                'phone' => $in->phone,
                'description' => $in->description,
                'image' => $path,
                'link' => $in->link,
                'status' => ReviewStatus::Pending->value,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        $this->admin->send($in->email, new AdvertiseThankYouMail($ad->toArray()));
        $this->admin->mailAdminUsers(new AdvertiseAdminMail($ad->toArray()));
        $this->admin->notify('New Advertise Request', e(($in->companyName ?: $in->contactPerson).' · '.$in->email));

        return $ad;
    }
}
