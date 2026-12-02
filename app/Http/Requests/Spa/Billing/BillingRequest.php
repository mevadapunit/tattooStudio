<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use App\Policies\SubscriptionPolicy;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Base for the billing area's requests: SPA session user, SubscriptionPolicy, SPA-shaped denials. */
abstract class BillingRequest extends FormRequest
{
    private ?Response $decision = null;

    public function actor(): ?User
    {
        return SpaSession::user();
    }

    protected function policy(): SubscriptionPolicy
    {
        return $this->container->make(SubscriptionPolicy::class);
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

    /** Trimmed string or null when empty. */
    protected function text(string $key): ?string
    {
        $v = trim((string) $this->input($key, ''));

        return $v === '' ? null : $v;
    }
}
