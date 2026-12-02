<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Actions;

use App\Domain\PublicSite\DTOs\ConventionInput;
use App\Domain\PublicSite\Exceptions\PublicFormRejected;
use App\Domain\PublicSite\Services\AdminNotifier;
use App\Domain\PublicSite\Services\SubmissionLimiter;
use App\Mail\ConventionAdminMail;
use App\Mail\ConventionThankYouMail;
use App\Models\ConventionSubmission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * ConventionSubmissionController@store: a Pending submission (Admin › Conventions) with its banner in
 * storage/app/public/ConventionBanners, the thank-you and admin mails and the admin bell notification.
 */
final class SubmitConvention
{
    public function __construct(private readonly SubmissionLimiter $limiter, private readonly AdminNotifier $admin) {}

    public function handle(ConventionInput $in): ConventionSubmission
    {
        $adminEmail = $this->admin->adminAddress()
            ?? throw PublicFormRejected::unavailable('Event submissions are not available right now. Please email info@tattoome.net.');
        $this->limiter->hit('convention', $in->contactEmail, 10, "You've submitted several events today. Please try again tomorrow or email info@tattoome.net.");

        $bannerName = time().'_'.uniqid().'.'.($in->banner->guessExtension() ?: 'jpg');
        $in->banner->storeAs('ConventionBanners', $bannerName, 'public');
        try {
            $submission = ConventionSubmission::query()->create([
                'vContactPerson' => $in->contactPerson,
                'vContactEmail' => $in->contactEmail,
                'vPhoneNumber' => $in->phoneNumber ? preg_replace('/\D/', '', $in->phoneNumber) : null,
                'vEventName' => $in->eventName,
                'vEventId' => $in->eventId,
                'vEventLocationName' => $in->eventLocationName,
                'vStreetAddress' => $in->streetAddress,
                'vCity' => $in->city,
                'vState' => $in->state,
                'vZip' => $in->zip,
                'vEventBanner' => 'ConventionBanners/'.$bannerName,
                'vEventBannerName' => $bannerName,
                'dEventStartDate' => $in->eventStartDate,
                'dEventEndDate' => $in->eventEndDate,
                'tEventDescription' => $in->eventDescription,
                'vFacebook' => $this->formatUrl($in->facebook, 'https://www.facebook.com/'),
                'vInstagram' => $this->formatUrl($in->instagram, 'https://www.instagram.com/'),
                'vWebsite' => $this->formatUrl($in->eventWebsite, 'https://'),
                'vEmail' => $in->email,
                'vTickets' => $this->formatUrl($in->tickets, 'https://'),
                'tBoothInformation' => $in->boothInformation,
                'iNumberOfTattooArtists' => $in->numberOfArtists,
                'iNumberOfVendors' => $in->numberOfVendors,
                'bConsent' => true,
                'latitude' => $in->latitude,
                'longitude' => $in->longitude,
                'eStatus' => 'Pending',
                'vRejectReason' => null,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete('ConventionBanners/'.$bannerName);
            throw $e;
        }

        $this->admin->send($in->contactEmail, new ConventionThankYouMail($submission));
        $this->admin->send($adminEmail, new ConventionAdminMail($submission));
        $this->admin->notify('New Convention Submission', $this->describe($in, $submission));

        return $submission;
    }

    /** ConventionSubmissionController::formatUrl: bare handles get the site prefix; http → https; www. → https://www. */
    public function formatUrl(?string $url, string $prefix): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (preg_match('/^(https?:\/\/|www\.)/i', $url)) {
            $url = preg_replace('/^http:\/\//i', 'https://', $url);

            return preg_match('/^www\./i', $url) ? 'https://'.$url : $url;
        }
        $url = ltrim($url, '/');
        $host = (string) (parse_url($prefix, PHP_URL_HOST) ?? '');

        return $host !== '' && str_contains($url, $host) ? 'https://'.$url : $prefix.$url;
    }

    /** ConventionSubmissionController::buildConventionNotificationDescription (visitor input escaped). */
    private function describe(ConventionInput $in, ConventionSubmission $s): string
    {
        $m = '<strong>New Convention Submission</strong><br><br><strong>Contact Information:</strong><br>'
            .'<strong>Contact Person:</strong> '.e($in->contactPerson).'<br>'
            .'<strong>Contact Email:</strong> '.e($in->contactEmail).'<br>';
        if ($in->phoneNumber) {
            $m .= '<strong>Phone Number:</strong> '.e($in->phoneNumber).'<br>';
        }
        $m .= '<br><strong>Event Details:</strong><br><strong>Event Name:</strong> '.e($in->eventName).'<br>';
        if ($in->eventId) {
            $m .= '<strong>Event ID:</strong> '.e($in->eventId).'<br>';
        }
        if ($in->eventLocationName) {
            $m .= '<strong>Event Location:</strong> '.e($in->eventLocationName).'<br>';
        }
        $m .= '<strong>Address:</strong> '.e("{$in->streetAddress}, {$in->city}, {$in->state} {$in->zip}").'<br>'
            .'<strong>Start Date:</strong> '.Carbon::parse($in->eventStartDate)->format('m/d/Y').'<br>'
            .'<strong>End Date:</strong> '.Carbon::parse($in->eventEndDate)->format('m/d/Y').'<br>';
        $url = e(asset('storage/'.$s->vEventBanner));
        $m .= "<br><strong>Event Banner:</strong><br><a href='{$url}' target='_blank'><img src='{$url}' style='max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px; margin: 5px 0;'></a><br>";
        if ($in->numberOfArtists || $in->numberOfVendors) {
            $m .= '<br><strong>Event Stats:</strong><br>';
            $m .= $in->numberOfArtists ? '<strong>Number of Tattoo Artists:</strong> '.$in->numberOfArtists.'<br>' : '';
            $m .= $in->numberOfVendors ? '<strong>Number of Vendors:</strong> '.$in->numberOfVendors.'<br>' : '';
        }
        $links = array_filter(['Facebook' => $s->vFacebook, 'Instagram' => $s->vInstagram, 'Website' => $s->vWebsite, 'Email' => $s->vEmail, 'Tickets' => $s->vTickets]);
        if ($links !== []) {
            $m .= '<br><strong>Links:</strong><br>';
            foreach ($links as $label => $value) {
                $v = e((string) $value);
                $m .= $label === 'Email' ? "<strong>{$label}:</strong> {$v}<br>" : "<strong>{$label}:</strong> <a href='{$v}' target='_blank'>{$v}</a><br>";
            }
        }
        if ($in->boothInformation) {
            $m .= '<br><strong>Booth Information:</strong><br>'.e($in->boothInformation).'<br>';
        }

        return $m;
    }
}
