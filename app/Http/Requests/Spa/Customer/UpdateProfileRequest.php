<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Customer;

/** My profile: name, state, ZIP, mobile, sex. Email, username, DOB and lead source are read-only. */
final class UpdateProfileRequest extends CustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:50'],
            'lastName' => ['required', 'string', 'max:50'],
            'state' => ['required', 'string', 'min:2', 'max:50'],
            'zipcode' => ['required', 'regex:/^\d{5}$/'],
            'phone' => ['required', 'regex:/^\d{10}$/'],
            'sex' => ['required', 'in:MALE,FEMALE,OTHER'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'firstName.required' => 'First name is required',
            'lastName.required' => 'Last name is required',
            'firstName.max' => 'At most 50 characters',
            'lastName.max' => 'At most 50 characters',
            'state.*' => 'Select your state',
            'zipcode.*' => 'Enter a 5-digit ZIP code',
            'phone.required' => 'Enter the mobile number',
            'phone.regex' => 'Enter a valid 10-digit mobile number',
            'sex.*' => 'Select an option',
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/\D/', '', (string) $this->input('phone'));
        // "+1 (555) 123-4567" → 10 digits, as the legacy column stores it.
        if (strlen($phone) === 11 && str_starts_with($phone, '1')) {
            $phone = substr($phone, 1);
        }
        $this->merge([
            'phone' => $phone,
            'firstName' => trim((string) $this->input('firstName')),
            'lastName' => trim((string) $this->input('lastName')),
            'zipcode' => trim((string) $this->input('zipcode')),
            'sex' => strtoupper(trim((string) $this->input('sex'))),
        ]);
    }
}
