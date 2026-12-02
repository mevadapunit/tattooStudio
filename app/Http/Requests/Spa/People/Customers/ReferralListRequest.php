<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Domain\People\DTOs\ReferralFilters;
use App\Domain\People\Enums\ReferralStatus;
use App\Models\Referral;
use Illuminate\Validation\Rule;

/** GET /referrals (artist) and /admin/referrals (admin): ?q=&status=&from=&to=&artistId=&sort= */
final class ReferralListRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can($this->routeIs('*.admin.*') ? 'oversee' : 'viewAny', Referral::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', ...ReferralStatus::apiValues()])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'artistId' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): ReferralFilters
    {
        return new ReferralFilters(
            q: $this->text('q'),
            status: ReferralStatus::fromApi((string) $this->query('status', 'all')),
            from: $this->text('from'),
            to: $this->text('to'),
            artistId: $this->routeIs('*.admin.*') && $this->integer('artistId') > 0 ? $this->integer('artistId') : null,
        );
    }
}
