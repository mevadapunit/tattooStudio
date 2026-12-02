<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** GET /billing/sales/artists: the sales rep's own artists with their plans. */
final class SalesArtistPlansRequest extends ListArtistPlansRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn ($u) => $this->policy()->viewOwnArtists($u));
    }
}
