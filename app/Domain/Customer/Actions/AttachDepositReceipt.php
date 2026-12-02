<?php

declare(strict_types=1);

namespace App\Domain\Customer\Actions;

use App\Domain\Customer\Exceptions\CustomerRuleViolation;
use App\Domain\Customer\Services\AppointmentPermissions;
use App\Models\Appointment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Photo / screenshot of the payment receipt, kept on the private disk, attached before the deposit is submitted. */
final class AttachDepositReceipt
{
    public const FOLDER = 'deposits/receipts';

    public function __construct(private readonly AppointmentPermissions $permissions) {}

    public function handle(Appointment $a, UploadedFile $photo): void
    {
        if (! $this->permissions->for($a)['canPay']) {
            throw CustomerRuleViolation::conflict("A receipt can't be added to this appointment right now.");
        }
        $path = $photo->storeAs(self::FOLDER, Str::random(32).'.'.$photo->extension(), 'local');
        $old = $a->deposit_receipt;
        $a->forceFill(['deposit_receipt' => $path])->save();
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }
    }
}
