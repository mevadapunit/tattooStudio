<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Domain\People\DTOs\ReferralData;
use App\Models\Referral;

/** POST /referrals, PUT /referrals/{id} (tattoome-next referralSchema, same messages). */
final class ReferralFormRequest extends CustomersRequest
{
    public function authorize(): bool
    {
        return $this->can('create', Referral::class);
    }

    protected function prepareForValidation(): void
    {
        $handle = trim((string) $this->input('instagram', ''));
        $handle = preg_replace(['/^@/', '#^https?://(www\.)?instagram\.com/#i', '#/.*$#'], '', $handle) ?? '';
        $this->merge([
            'firstName' => trim((string) $this->input('firstName', '')),
            'lastName' => trim((string) $this->input('lastName', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'instagram' => $handle,
            'phone' => PhoneRule::blank((string) $this->input('phone')) ? null : trim((string) $this->input('phone')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:50'],
            'lastName' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', new PhoneRule],
            'email' => ['required', 'string', 'email', 'max:255'],
            'instagram' => ['required', 'string', 'regex:/^[a-zA-Z0-9._]{1,30}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'firstName.required' => 'Enter the first name',
            'firstName.max' => 'At most 50 characters',
            'lastName.max' => 'At most 50 characters',
            'email.required' => 'Enter a valid email address',
            'email.email' => 'Enter a valid email address',
            'email.max' => 'At most 255 characters',
            'instagram.required' => 'Enter a valid Instagram handle',
            'instagram.regex' => 'Enter a valid Instagram handle',
        ];
    }

    public function data(): ReferralData
    {
        $phone = $this->input('phone');

        return new ReferralData(
            firstName: (string) $this->input('firstName'),
            lastName: $this->text('lastName'),
            phone: $phone === null ? null : PhoneRule::national((string) $phone),
            email: (string) $this->input('email'),
            instagram: (string) $this->input('instagram'),
        );
    }
}
