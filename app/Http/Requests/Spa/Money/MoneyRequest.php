<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

use App\Http\Middleware\SpaAuthenticate;
use App\Models\User;
use App\Policies\ExpensePolicy;
use App\Policies\PaymentPolicy;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base for the money area's requests: SPA session user, the payment policy (staff, not the front
 * desk), SPA-shaped denials. Row scope is checked by ScopedRecords (404 outside scope).
 */
abstract class MoneyRequest extends FormRequest
{
    protected const DAY = 'date_format:Y-m-d';

    protected const MONEY_MAX = 1000000;

    private ?Response $decision = null;

    public function authorize(): bool
    {
        return $this->decide(fn (User $u) => $this->container->make(PaymentPolicy::class)->viewAny($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    protected function catalogAdmin(): bool
    {
        return $this->decide(fn (User $u) => $this->container->make(ExpensePolicy::class)->manageCatalog($u));
    }

    /** @param callable(User): (Response|bool) $check */
    protected function decide(callable $check): bool
    {
        $actor = SpaSession::user();
        $result = $actor ? $check($actor) : false;
        $this->decision = $result instanceof Response ? $result : ($result ? Response::allow() : Response::deny());

        return $this->decision->allowed();
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(SpaAuthenticate::error(403, 'FORBIDDEN', $this->decision?->message() ?: 'You do not have access to this area.'));
    }

    /** @return array<string, list<string>> */
    protected function moneyRule(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'numeric', 'min:0', 'max:'.self::MONEY_MAX];
    }
}
