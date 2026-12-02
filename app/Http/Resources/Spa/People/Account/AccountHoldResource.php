<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET /spa-api/artist-account/hold: is the signed-in artist on hold? (public /account-blocked page)
 *
 * @property-read User|null $resource
 */
final class AccountHoldResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'signedIn' => $this->resource !== null,
            'held' => $this->resource !== null && (int) $this->resource->account_hold === 1,
            'contactEmail' => 'info@tattoome.net',
        ];
    }
}
