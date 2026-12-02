<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

use App\Domain\Billing\DTOs\AssignPlanData;
use App\Domain\Billing\Enums\AssignDuration;

/** POST /billing/admin/artists/{id}/assign { planId, durationType, expiryDate?, manualYears?, notes? }. */
final class AssignPlanRequest extends BillingRequest
{
    public function authorize(): bool
    {
        return $this->decide(fn ($u) => $this->policy()->assign($u));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'planId' => ['required', 'integer', 'min:1'],
            'durationType' => ['required', 'in:auto,date,years'],
            'expiryDate' => ['nullable', 'required_if:durationType,date', 'date_format:Y-m-d'],
            'manualYears' => ['nullable', 'required_if:durationType,years', 'integer', 'min:1', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'planId.required' => 'Choose a plan',
            'planId.min' => 'Choose a plan',
            'expiryDate.required_if' => 'Pick an expiry date',
            'expiryDate.date_format' => 'Pick an expiry date',
            'manualYears.required_if' => 'Choose the number of years',
            'manualYears.min' => 'At least 1 year',
            'manualYears.max' => 'At most 10 years',
            'notes.max' => 'At most 1000 characters',
        ];
    }

    public function data(): AssignPlanData
    {
        $duration = AssignDuration::from((string) $this->input('durationType'));

        return new AssignPlanData(
            $this->integer('planId'),
            $duration,
            $duration === AssignDuration::Date ? $this->text('expiryDate') : null,
            $duration === AssignDuration::Years ? $this->integer('manualYears') : null,
            $this->text('notes'),
        );
    }
}
