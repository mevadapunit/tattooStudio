<?php

declare(strict_types=1);

namespace App\Domain\People\Services;

use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Studio Admin (front desk) password: set, change or clear. The front desk signs in with the shop
 * email and this password, so it must differ from other artists sharing that studio email.
 */
final class StudioAdminPassword
{
    /** @return array{studioAdminActive: bool, message: string} */
    public function set(User $artist, ?string $password): array
    {
        $data = $artist->artistData;
        if ($password === null) {
            $data?->forceFill(['shop_password' => null])->save();

            return ['studioAdminActive' => false, 'message' => 'Studio Admin access removed.'];
        }
        $shopEmail = strtolower(trim((string) $data?->shop_email));
        if ($data === null || $shopEmail === '') {
            throw ValidationException::withMessages(['password' => 'Please enter the Shop/Studio Email first - the Studio Admin signs in with it.']);
        }
        $taken = ArtistData::query()
            ->whereRaw('LOWER(shop_email) = ?', [$shopEmail])
            ->where('artist_id', '!=', $artist->id)
            ->whereNotNull('shop_password')
            ->pluck('shop_password')
            ->contains(fn ($hash): bool => is_string($hash) && $hash !== '' && Hash::check($password, $hash));
        if ($taken) {
            throw ValidationException::withMessages(['password' => 'Another artist at this studio email already uses this password. Please choose a different one.']);
        }
        $data->forceFill(['shop_password' => Hash::make($password)])->save();

        return ['studioAdminActive' => true, 'message' => 'Studio Admin password saved.'];
    }
}
