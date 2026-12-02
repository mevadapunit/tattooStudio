<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Exceptions\AuthFailure;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the auth area's requests: the signed-in account comes from SpaSession (several guards),
 * and a denied policy answers in the SPA error shape `{ error: { code: FORBIDDEN, message } }`.
 */
abstract class SpaFormRequest extends FormRequest
{
    private ?Response $decision = null;

    public function authorize(): bool
    {
        return true;
    }

    public function actor(): ?User
    {
        return SpaSession::user();
    }

    /**
     * Record a policy decision about the signed-in account; a denial message is shown as is.
     * Usage: `return $this->decide(fn (User $u) => $policy->changePassword($u));` (guests are denied).
     *
     * @param  callable(User): (Response|bool)  $policyCheck
     */
    protected function decide(callable $policyCheck): bool
    {
        $actor = $this->actor();
        $result = $actor ? $policyCheck($actor) : false;
        $this->decision = $result instanceof Response ? $result : ($result ? Response::allow() : Response::deny());

        return $this->decision->allowed();
    }

    protected function failedAuthorization(): void
    {
        throw AuthFailure::of(403, 'FORBIDDEN', $this->decision?->message() ?: 'You do not have access to this area.');
    }

    /** Lower-cased, trimmed email (before validation). */
    protected function normaliseEmail(string ...$keys): void
    {
        foreach ($keys as $key) {
            if ($this->has($key) && $this->input($key) !== null) {
                $this->merge([$key => strtolower(trim((string) $this->input($key)))]);
            }
        }
    }
}
