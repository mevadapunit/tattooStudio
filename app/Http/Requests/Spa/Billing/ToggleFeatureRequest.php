<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** POST /billing/admin/features/toggle { planId, featureId, isEnabled }. */
final class ToggleFeatureRequest extends AdminCatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'planId' => ['required', 'integer', 'min:1'],
            'featureId' => ['required', 'integer', 'min:1'],
            'isEnabled' => ['required', 'boolean'],
        ];
    }
}
