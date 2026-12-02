<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\DTOs\IssuedCode;
use App\Domain\Auth\Enums\OtpPurpose;
use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Services\AuthMailer;
use App\Domain\Auth\Services\OneTimeCodes;
use App\Models\Customers;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;

/**
 * Customer sign-up (tattoome-next POST /auth/register): the account waits for email verification
 * (email_verification_pending) and a 6-digit code is emailed.
 */
final class RegisterCustomer
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Hasher $hasher,
        private readonly OneTimeCodes $codes,
        private readonly AuthMailer $mailer,
    ) {}

    /** @param array<string, mixed> $data validated RegisterRequest data */
    public function handle(array $data, bool $otherLeadSource): IssuedCode
    {
        // Blade rule: one email may be an artist and a customer, never two non-artist accounts.
        if (User::query()->where('email', $data['email'])->where('type', '!=', 'artist')->exists()) {
            throw AuthFailure::field('email', 'This email is already registered');
        }
        if (User::query()->where('username', $data['username'])->exists()) {
            throw AuthFailure::field('username', 'This username is taken');
        }

        $user = $this->db->transaction(function () use ($data, $otherLeadSource): User {
            $user = new User;
            $user->forceFill([
                'name' => trim($data['firstName']).' '.trim($data['lastName']),
                'username' => trim($data['username']),
                'email' => $data['email'],
                'phone' => substr($data['phone'], -10),
                'state' => $data['state'],
                'zipcode' => $data['zipcode'],
                'country' => 'United States',
                'dob' => CarbonImmutable::parse($data['dob'])->toDateString(),
                'sex' => ucfirst(strtolower($data['sex'])),
                'lead_source' => $data['leadSourceId'],
                'other_lead_source' => $otherLeadSource ? trim((string) $data['otherLeadSource']) : null,
                'password' => $this->hasher->make($data['password']),
                'type' => 'customer',
                'status' => 1,
                'email_verification_pending' => true,
            ])->save();
            Customers::query()->create(['user_id' => $user->id, 'email' => $user->email, 'status' => 1]);

            return $user;
        });

        $issued = $this->codes->issue(OtpPurpose::VerifyEmail->value, $user->email);
        $this->mailer->otp($user->email, $user->name, $issued->code, OtpPurpose::VerifyEmail);

        return $issued;
    }
}
