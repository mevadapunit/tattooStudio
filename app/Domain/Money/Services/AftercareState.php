<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Support\Mailable;
use App\Domain\Money\Support\Money;
use App\Models\Appointment;
use App\Models\PaymentModel;
use App\Models\User;
use Carbon\Carbon;

/**
 * Aftercare is the step after the tattoo is finished and paid in full. A payment without an
 * appointment, or a walk-in (tattooed on the spot), counts as a finished job.
 */
final class AftercareState
{
    /** @return array{ready: bool, done: bool, due: float, email: bool, sentAt: string|null} */
    public function for(PaymentModel $p): array
    {
        $appt = $p->appointment_id ? Appointment::query()->with('quote:id,quote_type')->find($p->appointment_id, ['id', 'quote_id', 'completed_at']) : null;
        $walkIn = $appt && ! $appt->completed_at && (int) ($appt->quote?->quote_type ?? 0) === 1;
        $done = ! $p->appointment_id || ! $appt || (bool) $appt->completed_at || $walkIn;
        $due = Money::round(max(Money::num($p->price) - Money::num($p->deposit_total), 0));
        $email = User::query()->whereKey($p->customer_id)->value('email');
        $sent = $p->aftercare_sent_at ?? null;

        return [
            'ready' => $done && $due <= 0,
            'done' => $done,
            'due' => $due,
            'email' => Mailable::ok($email),
            'sentAt' => $sent ? Carbon::parse($sent)->toIso8601String() : null,
        ];
    }

    /** Why aftercare can't go out yet (null when it can). */
    public function blocker(array $s): ?string
    {
        $owed = Money::format((float) $s['due']);
        if (! $s['done'] && $s['due'] > 0) {
            return "Aftercare goes out once the tattoo is finished and paid in full. Mark the tattoo as finished and take the remaining {$owed} first.";
        }
        if (! $s['done']) {
            return 'Aftercare goes out once the tattoo is finished. Mark the tattoo as finished first.';
        }
        if ($s['due'] > 0) {
            return "Aftercare goes out once the tattoo is paid in full. {$owed} is still to pay.";
        }

        return null;
    }
}
