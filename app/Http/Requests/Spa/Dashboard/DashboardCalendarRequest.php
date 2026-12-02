<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Dashboard;

use App\Domain\Dashboard\Support\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** GET /spa-api/dashboard/calendar?from=yyyy-mm-dd&to=yyyy-mm-dd[&artistId=] (up to two months). */
final class DashboardCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'artistId' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isEmpty() && $this->from()->diffInDays($this->to()) > 62) {
                $v->errors()->add('to', 'Choose a range of up to two months.');
            }
        });
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('from'), ShopClock::TZ);
    }

    public function to(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('to'), ShopClock::TZ);
    }

    public function artistId(): ?int
    {
        return $this->filled('artistId') ? (int) $this->input('artistId') : null;
    }
}
