<?php

declare(strict_types=1);

namespace App\Domain\Money\Services;

use App\Domain\Money\Support\DepositLog;
use App\Domain\Money\Support\Mailable;
use App\Mail\AfterCareInstruction;
use App\Mail\PaymentInvoiceMail;
use App\Models\Appointment;
use App\Models\PaymentModel;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Psr\Log\LoggerInterface;

/**
 * Receipt (PaymentInvoiceMail: invoice PDF + aftercare PDF) and the aftercare email
 * (AfterCareInstruction). A mail failure never undoes the payment.
 */
final class ReceiptMailer
{
    public const QUEUED = 'queued';

    public const NO_EMAIL = 'no-email';

    public const FAILED = 'failed';

    public function __construct(
        private readonly Mailer $mailer,
        private readonly DepositLog $logs,
        private readonly LoggerInterface $log,
    ) {}

    /** @param array{amount: float, method: string, tips: float}|null $installment */
    public function receipt(int $paymentId, ?array $installment = null, bool $throw = false): string
    {
        try {
            $p = PaymentModel::query()->find($paymentId);
            $customer = $p ? User::query()->find($p->customer_id) : null;
            if (! $p) {
                return self::FAILED;
            }
            if (! $customer || ! Mailable::ok($customer->email)) {
                return self::NO_EMAIL;
            }
            $data = [
                'customer' => $customer,
                'artist' => User::query()->find($p->artist_id),
                'payment' => $p,
                'placement' => $p->placement && ctype_digit((string) $p->placement) ? Placement::query()->find((int) $p->placement) : null,
                'appointment' => $p->appointment_id ? Appointment::query()->find($p->appointment_id) : null,
            ];
            if ($installment) {
                $data += ['log' => json_decode((string) $p->deposit_log, true) ?: [], 'tips' => $p->tips ?? 0, 'tip_cc_fees' => $p->tip_cc_fees ?? 0];
            }
            $this->mailer->to($customer->email)->send(new PaymentInvoiceMail($data));

            return self::QUEUED;
        } catch (\Throwable $e) {
            if ($throw) {
                throw $e;
            }
            $this->log->error("Money: receipt for payment #{$paymentId} not sent - ".$e->getMessage());

            return self::FAILED;
        }
    }

    public function aftercare(PaymentModel $p): string
    {
        $customer = User::query()->find($p->customer_id);
        if (! $customer || ! Mailable::ok($customer->email)) {
            return self::NO_EMAIL;
        }
        $this->mailer->to($customer->email)->send(new AfterCareInstruction($customer));
        PaymentModel::query()->whereKey($p->id)->update(['aftercare_sent_at' => now()]);

        return self::QUEUED;
    }
}
