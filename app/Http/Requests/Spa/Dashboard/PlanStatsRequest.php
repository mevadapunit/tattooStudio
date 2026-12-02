<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

/** GET /spa-api/dashboard/plans?from=&to= (admin and sales; the route limits the roles). */
final class PlanStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
