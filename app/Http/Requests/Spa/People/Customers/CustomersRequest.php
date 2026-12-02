<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Domain\Spa\Enums\PanelRole;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base for the customers / referrals requests: the signed-in panel user and policy checks. */
abstract class CustomersRequest extends FormRequest
{
    public function actor(): User
    {
        return SpaSession::user() ?? abort(401);
    }

    public function role(): PanelRole
    {
        return PanelRole::from((string) SpaSession::role());
    }

    protected function can(string $ability, mixed $arguments): bool
    {
        $user = SpaSession::user();
        if ($user === null) {
            return false;
        }
        Gate::forUser($user)->authorize($ability, $arguments);

        return true;
    }

    protected function text(string $key): ?string
    {
        $value = trim((string) $this->input($key, ''));

        return $value === '' ? null : $value;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
