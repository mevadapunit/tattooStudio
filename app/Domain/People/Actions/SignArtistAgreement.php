<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\People\DTOs\AgreementSignature;
use App\Domain\People\Enums\AgreementRecipient;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Mail\ArtistAgreementSignedMail;
use App\Models\AgreementMailLog;
use App\Models\ArtistAgreement;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Signs the artist content license (Blade artist\AgreementController::store): stores the signature
 * PNG and the PDF on the public disk, marks the artist Verified and emails the artist, the sales
 * rep who created them and the admin, logging each send in agreement_mail_logs.
 * Unlike Blade, signed_at is the server time and an already verified artist can't sign again.
 */
final class SignArtistAgreement
{
    private const TZ = 'America/Los_Angeles';

    public function handle(User $artist, AgreementSignature $signature): ArtistAgreement
    {
        if ($artist->artist_verified === 'Verified') {
            throw PeopleFailure::of(409, 'ALREADY_SIGNED', 'You have already signed the license agreement.');
        }

        $signaturePath = 'ArtistSignatures/signature_'.$artist->id.'_'.time().'.png';
        Storage::disk('public')->put($signaturePath, $signature->png);

        $agreement = ArtistAgreement::create([
            'artist_id' => $artist->id,
            'artist_name' => $signature->name,
            'artist_email' => $signature->email,
            'signature_image' => $signaturePath,
            'ip_address' => $signature->ip,
            'user_agent' => $this->createdByInfo($artist),
            'signed_at' => now(self::TZ),
        ]);

        $pdfPath = 'ArtistAgreements/agreement_'.$agreement->id.'_'.time().'.pdf';
        Storage::disk('public')->put($pdfPath, Pdf::loadView('artists.agreement.agreement-pdf', ['agreement' => $agreement])->output());
        $agreement->forceFill(['agreement_pdf' => $pdfPath])->save();

        $artist->forceFill(['artist_verified' => 'Verified'])->save();

        foreach ($this->recipients($artist, $agreement) as $email => $type) {
            $this->notify($agreement, $type, $email);
        }

        return $agreement;
    }

    /** @return array<string, AgreementRecipient> email => recipient type */
    private function recipients(User $artist, ArtistAgreement $agreement): array
    {
        $recipients = [(string) $agreement->artist_email => AgreementRecipient::Artist];
        $creator = $artist->created_by ? User::find($artist->created_by) : null;
        if ($creator?->email) {
            $recipients[$creator->email] ??= AgreementRecipient::Sales;
        }
        $admin = User::where('type', 'admin')->first();
        if ($admin?->email) {
            $recipients[$admin->email] ??= AgreementRecipient::Admin;
        }

        return $recipients;
    }

    private function notify(ArtistAgreement $agreement, AgreementRecipient $type, string $email): void
    {
        $log = [
            'artist_agreement_id' => $agreement->id,
            'recipient_type' => $type->value,
            'recipient_email' => $email,
            'sent_at' => now(self::TZ),
        ];

        try {
            Mail::to($email)->send(new ArtistAgreementSignedMail(
                $agreement,
                ucfirst($type->value),
                'Artist License Agreement Signed - '.$agreement->artist_name,
            ));
            AgreementMailLog::create($log + ['status' => 'success']);
        } catch (\Throwable $e) {
            Log::error("Error sending agreement email to {$type->value}: {$e->getMessage()}");
            AgreementMailLog::create($log + ['status' => 'failed', 'error_message' => $e->getMessage()]);
        }
    }

    /** Same text Blade stores in artist_agreements.user_agent. */
    private function createdByInfo(User $artist): string
    {
        $creator = $artist->created_by ? User::find($artist->created_by) : null;

        return $creator ? 'Name: '.$creator->name.' | Email: '.$creator->email : 'Admin';
    }
}
