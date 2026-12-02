<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Inbox;

use App\Domain\PublicSite\Enums\ContactUserType;
use App\Models\ContactUs;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ContactUs */
final class ContactMessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->iContactUsId,
            'fullName' => $this->vFullName,
            'email' => $this->vEmail,
            'phone' => $this->vPhone ?: null,
            'message' => $this->tMessage,
            'userType' => (ContactUserType::tryFrom((string) $this->eUserType) ?? ContactUserType::Customer)->api(),
            'createdAt' => $this->created_at?->format('Y-m-d\TH:i:s'),
        ];
    }
}
