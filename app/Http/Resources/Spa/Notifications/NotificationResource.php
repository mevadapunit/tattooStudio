<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Notifications;

use App\Domain\Dashboard\Support\ShopClock;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Notification $resource */
final class NotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $read = (int) $this->resource->eRead === 1;

        return [
            'id' => (int) $this->resource->id,
            'title' => (string) $this->resource->title,
            'message' => $this->resource->message,
            'type' => $this->resource->getAttribute('type'),
            'link' => $this->resource->getAttribute('link'),
            'read' => $read,
            'isRead' => $read,
            'createdAt' => app(ShopClock::class)->stamp($this->resource->created_at),
        ];
    }
}
