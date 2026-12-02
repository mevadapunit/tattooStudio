<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Domain\People\Exceptions\CustomersFailure;
use App\Models\Sales;
use App\Models\User;

/** Is this email / username free for a new customer? (live check + the final guard on create) */
final class CustomerAvailability
{
    private const ROLE_LABEL = ['admin' => 'an Admin', 'sales' => 'a Sales', 'artist' => 'an Artist', 'customer' => 'a Customer'];

    /** @return array<string, array{available: bool, message: string|null}> */
    public function check(?string $email, ?string $username): array
    {
        $out = [];
        $email = trim((string) $email);
        $username = trim((string) $username);
        if ($email !== '') {
            $m = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->emailProblem($email) : 'Enter a valid email address';
            $out['email'] = ['available' => $m === null, 'message' => $m];
        }
        if ($username !== '') {
            $m = preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $username) ? $this->usernameProblem($username) : '3–30 letters, numbers, dots or underscores';
            $out['username'] = ['available' => $m === null, 'message' => $m];
        }

        return $out;
    }

    public function assertAvailable(string $email, string $username): void
    {
        $fields = array_filter(['email' => $this->emailProblem($email), 'username' => $this->usernameProblem($username)]);
        if ($fields !== []) {
            throw CustomersFailure::conflict((string) reset($fields), $fields);
        }
    }

    private function emailProblem(string $email): ?string
    {
        $type = User::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->value('type');
        if ($type === null && Sales::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
            $type = 'sales';
        }

        return $type === null ? null : 'This email is already registered as '.(self::ROLE_LABEL[$type] ?? 'an existing').' account.';
    }

    private function usernameProblem(string $username): ?string
    {
        return User::query()->whereRaw('LOWER(username) = ?', [strtolower($username)])->exists() ? 'This username is already taken.' : null;
    }
}
