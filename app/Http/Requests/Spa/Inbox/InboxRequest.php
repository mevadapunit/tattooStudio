<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Inbox;

use App\Http\Middleware\SpaAuthenticate;
use App\Models\AdvertiseHere;
use App\Models\ContactUs;
use App\Spa\SpaSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

/**
 * Base of the Admin › Contact / Advertise requests: the route says which inbox (`contact` or `advertise`),
 * authorised through ContactUsPolicy / AdvertiseHerePolicy for the SPA session's user.
 */
abstract class InboxRequest extends FormRequest
{
    private ?Model $row = null;

    /** @return class-string<Model> */
    protected function modelClass(): string
    {
        return str_contains((string) $this->route()?->getName(), '.advertise.') ? AdvertiseHere::class : ContactUs::class;
    }

    protected function allows(string $ability, mixed $arguments = null): bool
    {
        return Gate::forUser(SpaSession::user())->allows($ability, $arguments ?? $this->modelClass());
    }

    /** The row in the route ({id}); a 404 in the SPA's error shape when missing. */
    public function row(): Model
    {
        return $this->row ??= $this->modelClass()::query()->find((int) $this->route('id'))
            ?? throw new HttpResponseException(SpaAuthenticate::error(404, 'NOT_FOUND', ($this->modelClass() === AdvertiseHere::class ? 'Advertise request' : 'Message').' was not found.'));
    }
}
