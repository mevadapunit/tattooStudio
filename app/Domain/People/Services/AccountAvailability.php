<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Models\Sales;
use App\Models\User;

/** Live email / username checks for the create forms (tattoome-next GET /people/availability). */
final class AccountAvailability
{
    private const ROLE_LABEL = ['admin' => 'Admin', 'sales' => 'Sales', 'artist' => 'Artist', 'customer' => 'Customer'];

    public function emailProblem(string $email, ?int $excludeId = null): ?string
    {
        $email = strtolower(trim($email));
        $type = User::query()->whereRaw('LOWER(email) = ?', [$email])
            ->when($excludeId, fn ($q, int $id) => $q->where('id', '!=', $id))
            ->value('type');
        if ($type === null && Sales::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $type = 'sales';
        }
        if ($type === null) {
            return null;
        }
        $label = self::ROLE_LABEL[$type] ?? ucfirst((string) $type);

        return sprintf('This email is already registered as %s %s account.', preg_match('/^[AEIOU]/', $label) ? 'an' : 'a', $label);
    }

    public function usernameProblem(string $username, ?int $excludeId = null): ?string
    {
        $taken = User::query()->whereRaw('LOWER(username) = ?', [strtolower(trim($username))])
            ->when($excludeId, fn ($q, int $id) => $q->where('id', '!=', $id))
            ->exists();

        return $taken ? 'This username is already taken.' : null;
    }

    /** @return array<string, array{available: bool, message: ?string}> */
    public function check(?string $email, ?string $username, ?int $excludeId = null): array
    {
        $out = [];
        if ($email !== null && $email !== '') {
            $m = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->emailProblem($email, $excludeId) : 'Enter a valid email address';
            $out['email'] = ['available' => $m === null, 'message' => $m];
        }
        if ($username !== null && $username !== '') {
            $m = preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $username) ? $this->usernameProblem($username, $excludeId) : '3–30 letters, numbers, dots or underscores';
            $out['username'] = ['available' => $m === null, 'message' => $m];
        }

        return $out;
    }
}
