<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Queries\CustomerRecords;
use App\Domain\Customer\Services\AppointmentPermissions;
use App\Domain\Customer\Services\BookingMailer;
use App\Domain\Customer\Services\DepositMethods;
use App\Models\Appointment;

/** Direct deposit: amount from the quote, only while one is owed; a confirmation number or a receipt photo. */
final class SubmitDeposit
{
    public function __construct(
        private readonly AppointmentPermissions $permissions,
        private readonly DepositMethods $methods,
        private readonly BookingMailer $mailer,
        private readonly CustomerRecords $records,
    ) {}

    public function handle(Appointment $a, string $paymentMethod, ?string $transactionId): Appointment
    {
        if (! $this->permissions->for($a)['canPay']) {
            throw CustomerRuleViolation::conflict($a->appointment_status === 'DEPOSIT_SUBMITTED'
                ? 'Your deposit was already submitted and is waiting for the artist to verify it.'
                : "A deposit can't be submitted for this appointment.");
        }
        $method = collect($this->methods->for($a->artist)['methods'])->first(fn (string $m): bool => strcasecmp($m, $paymentMethod) === 0)
            ?? throw CustomerRuleViolation::invalid("Choose one of the artist's payment methods.", ['paymentMethod' => 'Choose one of the listed payment methods.']);
        $txn = $transactionId !== null && trim($transactionId) !== '' ? trim($transactionId) : null;
        if ($txn === null && ! $a->deposit_receipt) {
            throw CustomerRuleViolation::invalid('Add a photo of your receipt or type the confirmation number.', ['transactionId' => 'Add a receipt photo or the confirmation number']);
        }

        $updated = Appointment::whereKey($a->id)->where('appointment_status', $a->appointment_status)->update([
            'transaction_id' => $txn,
            'payment_method' => $method,
            'deposit_amount' => $this->permissions->deposit($a),
            'appointment_status' => 'DEPOSIT_SUBMITTED',
            'reason' => null,
        ]);
        if ($updated === 0) {
            throw CustomerRuleViolation::conflict('This appointment changed in the meantime. Please refresh and try again.');
        }

        $fresh = $this->records->reload($a);
        $this->mailer->safely(fn () => $this->mailer->sendDepositSubmittedToArtist($fresh));

        return $fresh;
    }
}
