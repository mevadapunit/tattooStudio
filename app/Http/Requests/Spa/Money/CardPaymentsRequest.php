<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;

/** Card payments (Stripe Connect): the artist's own account only. */
final class CardPaymentsRequest extends MoneyRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn (User $u) => SpaSession::role() === 'ARTIST' && ! SpaSession::isStudioAdmin() ? Response::allow() : Response::deny('Only the artist can connect card payments.'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['returnPath' => ['nullable', 'string', 'in:/studio/settings,/studio/walk-ins/new,/studio/profile,/studio/settings/payments']];
    }
}
