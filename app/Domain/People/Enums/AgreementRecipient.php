<?php

declare(strict_types=1);

namespace App\Domain\People\Enums;

/** Who receives the "agreement signed" email (agreement_mail_logs.recipient_type). */
enum AgreementRecipient: string
{
    case Artist = 'artist';
    case Sales = 'sales';
    case Admin = 'admin';
}
