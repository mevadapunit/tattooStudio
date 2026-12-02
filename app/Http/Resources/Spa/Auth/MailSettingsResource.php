<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Auth;

use App\Models\Spa\Auth\MailSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** GET /admin/mail-settings: `{ settings, fallback, redirectDomain }`. */
final class MailSettingsResource extends JsonResource
{
    public static $wrap = null;

    /** @param array<string, mixed> $fallback */
    public function __construct(?MailSetting $resource, private readonly array $fallback)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $s = $this->resource;

        return [
            'settings' => $s ? [
                'enabled' => (bool) $s->enabled,
                'host' => (string) $s->host,
                'port' => (int) $s->port,
                'secure' => (bool) $s->secure,
                'user' => (string) $s->username,
                'fromAddress' => (string) $s->from_address,
                'fromName' => (string) $s->from_name,
                'hasPassword' => (bool) $s->password,
            ] : null,
            'fallback' => $this->fallback,
            'redirectDomain' => null,
        ];
    }
}
