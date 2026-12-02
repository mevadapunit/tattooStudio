<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\Exceptions\PeopleFailure;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the artists / sales / artist-request endpoints. Subclasses name the policy check in
 * `access()`; the policies read the SPA session (any guard), so they are called directly.
 */
abstract class PeopleRequest extends FormRequest
{
    abstract protected function access(User $user): Response;

    public function authorize(): bool
    {
        $user = SpaSession::user();
        if (! $user) {
            return false;
        }
        $decision = $this->access($user);
        if ($decision->denied()) {
            throw $decision->status() === 404
                ? PeopleFailure::notFound('This item')
                : PeopleFailure::forbidden((string) ($decision->message() ?: 'You do not have access to this area.'));
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    protected function text(string $key): ?string
    {
        $v = trim((string) $this->input($key, ''));

        return $v === '' ? null : $v;
    }
}
