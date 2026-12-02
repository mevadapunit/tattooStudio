<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

/** Staff actions written to people_activity_logs, with the label the artist "Activity" tab shows. */
enum ActivityAction: string
{
    case ArtistCreate = 'artist.create';
    case ArtistUpdate = 'artist.update';
    case ArtistHold = 'artist.hold';
    case ArtistRelease = 'artist.release';
    case ArtistPasswordReset = 'artist.password_reset';
    case ArtistDelete = 'artist.delete';
    case ArtistInvite = 'artist.invite';
    case ArtistMetaUpdate = 'artist.meta_update';
    case ArtistAgreementSigned = 'artist.agreement_signed';
    case ImpersonationStart = 'impersonation.start';
    case ImpersonationStop = 'impersonation.stop';
    case SalesCreate = 'sales.create';
    case SalesUpdate = 'sales.update';
    case SalesInvite = 'sales.invite';
    case SalesDelete = 'sales.delete';
    case RequestApprove = 'artist_request.approve';
    case RequestReject = 'artist_request.reject';
    case RequestDelete = 'artist_request.delete';

    public function label(): string
    {
        return match ($this) {
            self::ArtistCreate => 'Account created',
            self::ArtistUpdate => 'Profile updated',
            self::ArtistHold => 'Account put on hold',
            self::ArtistRelease => 'Hold released',
            self::ArtistPasswordReset => 'Password changed by staff',
            self::ArtistDelete => 'Account deleted',
            self::ArtistInvite => 'Set-password link sent',
            self::ArtistMetaUpdate => 'Meta credentials updated',
            self::ArtistAgreementSigned => 'Agreement signed',
            self::ImpersonationStart => 'Signed in as this artist',
            self::ImpersonationStop => 'Switched back from this account',
            default => str_replace(['.', '_'], ' ', $this->value),
        };
    }

    public static function labelFor(string $action): string
    {
        return self::tryFrom($action)?->label() ?? str_replace(['.', '_'], ' ', $action);
    }
}
