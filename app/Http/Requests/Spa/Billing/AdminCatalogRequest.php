<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/** Admin-only billing reads (catalog, report, logs, artist plans). */
class AdminCatalogRequest extends BillingRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn ($u) => $this->policy()->manageCatalog($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'inactive' => ['nullable', 'in:0,1'],
        ];
    }
}
