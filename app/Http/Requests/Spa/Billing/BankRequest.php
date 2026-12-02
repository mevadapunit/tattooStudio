<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Billing;

/**
 * POST /billing/bank (link through Stripe Financial Connections) and PUT /billing/bank/{id}
 * (edit details; `fcAccountId` re-points live plans to a newly linked bank, no charge).
 */
final class BankRequest extends ArtistBillingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fcAccountId' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'max:255', 'regex:/^fca_[A-Za-z0-9]+$/'],
            'accountHolderName' => ['required', 'string', 'max:64'],
            'accountHolderType' => ['required', 'in:PERSONAL,BUSINESS'],
            'referenceInfo' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fcAccountId.required' => 'Link your bank account first',
            'fcAccountId.regex' => 'Link your bank account first',
            'accountHolderName.required' => "Enter the account holder's name",
            'accountHolderName.max' => 'At most 64 characters',
            'accountHolderType.required' => 'Choose personal or business',
            'accountHolderType.in' => 'Choose personal or business',
            'referenceInfo.max' => 'At most 255 characters',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['accountHolderName' => trim((string) $this->input('accountHolderName', ''))]);
    }

    /** The field names the ACH flows (copied from the Blade controller) expect. @return array<string, string|null> */
    public function achFields(): array
    {
        return [
            'full_name' => (string) $this->input('accountHolderName'),
            'acc_hold_type' => $this->input('accountHolderType') === 'BUSINESS' ? 'Business' : 'Personal',
            'ref_info' => $this->text('referenceInfo') ?? 'TattooMe Subscription',
            'fc_account_id' => $this->text('fcAccountId'),
        ];
    }
}
