<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\ArtistAccount;

use App\Http\Controllers\Spa\SpaController;
use App\Http\Resources\Spa\People\Account\AccountHoldResource;
use Illuminate\Support\Facades\Auth;

/** Public /account-blocked page: a held artist sees the notice, anyone else signed in moves on. */
final class AccountHoldController extends SpaController
{
    public function __invoke(): AccountHoldResource
    {
        return new AccountHoldResource(Auth::guard('artists')->user());
    }
}
