<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Auth;

use App\Domain\Auth\Services\TwoFactorService;
use App\Domain\Auth\Support\EmailMask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** GET /auth/2fa/status. @mixin User */
final class TwoFactorStatusResource extends JsonResource
{
    public static $wrap = null;

    public function __construct(User $resource, private readonly ?string $role)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $twoFactor = app(TwoFactorService::class);
        $enabled = (bool) $this->two_factor_enabled_at;

        return [
            'enabled' => $enabled,
            'method' => $twoFactor->method($this->resource)?->value,
            'emailHint' => EmailMask::mask((string) $this->email),
            'enabledAt' => $this->two_factor_enabled_at ? Carbon::parse($this->two_factor_enabled_at)->format('Y-m-d\TH:i:s') : null,
            'required' => $twoFactor->requiredFor($this->role),
            'backupCodesLeft' => $enabled ? count($twoFactor->backupHashes($this->resource)) : 0,
        ];
    }
}
