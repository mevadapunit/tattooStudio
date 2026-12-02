<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\Exceptions\PeopleFailure;
use App\Models\ArtistAccountRequest;
use App\Models\User;
use App\Policies\ArtistAccountRequestPolicy;
use Illuminate\Auth\Access\Response;

/** Admin › Artist requests: list, view, approve, delete. */
class ArtistRequestAccessRequest extends PeopleRequest
{
    protected function access(User $user): Response
    {
        return app(ArtistAccountRequestPolicy::class)->viewAny($user);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,new,approved,rejected,onboarded'],
            'sort' => ['nullable', 'string', 'max:30'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function artistRequest(): ArtistAccountRequest
    {
        return ArtistAccountRequest::query()->find((int) $this->route('id')) ?? throw PeopleFailure::notFound('Request');
    }
}
