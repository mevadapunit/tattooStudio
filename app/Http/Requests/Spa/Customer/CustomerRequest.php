<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

use App\Models\User;
use App\Policies\CustomerPortalPolicy;
use App\Spa\SpaSession;
use Illuminate\Foundation\Http\FormRequest;

/** Base for customer portal requests: the signed-in customer, gated by CustomerPortalPolicy::use. */
class CustomerRequest extends FormRequest
{
    public function authorize(CustomerPortalPolicy $policy): bool
    {
        $user = $this->customer();

        return $user !== null && $policy->use($user);
    }

    public function customer(): ?User
    {
        return SpaSession::user();
    }

    public function customerId(): int
    {
        return (int) $this->customer()?->id;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
