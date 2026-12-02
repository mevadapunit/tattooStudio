<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Bookings;

use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Base for the bookings area's requests: SPA session user, denials in the SPA error shape. */
abstract class BookingsRequest extends FormRequest
{
    private ?Response $decision = null;

    public function actor(): ?User
    {
        return SpaSession::user();
    }

    /** @param callable(User): (Response|bool) $check */
    protected function decide(callable $check): bool
    {
        $actor = $this->actor();
        $result = $actor ? $check($actor) : false;
        $this->decision = $result instanceof Response ? $result : ($result ? Response::allow() : Response::deny());

        return $this->decision->allowed();
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(SpaAuthenticate::error(403, 'FORBIDDEN', $this->decision?->message() ?: 'You do not have access to this area.'));
    }
}
