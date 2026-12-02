<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Customers;

use App\Domain\People\DTOs\CustomerData;
use App\Models\Customers;

/**
 * POST /admin/customers and PUT /admin/customers/{id} (tattoome-next customerCreateSchema /
 * customerUpdateSchema, same messages). Username and email are only read on create.
 */
final class CustomerSheetRequest extends CustomersRequest
{
    private const STATES = ['AL', 'AK', 'AZ', 'AR', 'CA', 'CO', 'CT', 'DE', 'DC', 'FL', 'GA', 'HI', 'ID', 'IL', 'IN', 'IA', 'KS', 'KY', 'LA', 'ME', 'MD', 'MA', 'MI', 'MN', 'MS', 'MO', 'MT', 'NE', 'NV', 'NH', 'NJ', 'NM', 'NY', 'NC', 'ND', 'OH', 'OK', 'OR', 'PA', 'RI', 'SC', 'SD', 'TN', 'TX', 'UT', 'VT', 'VA', 'WA', 'WV', 'WI', 'WY', 'PR', 'VI', 'GU', 'AS', 'MP'];

    public function authorize(): bool
    {
        return $this->can('manage', Customers::class);
    }

    protected function prepareForValidation(): void
    {
        $trim = fn (string $k): string => trim((string) $this->input($k, ''));
        $this->merge([
            'name' => $trim('name'),
            'username' => $trim('username'),
            'email' => strtolower($trim('email')),
            'address' => $trim('address'),
            'city' => $trim('city'),
            'state' => $trim('state'),
            'zipcode' => $trim('zipcode'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', new PhoneRule],
            'address' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:50', 'in:'.implode(',', self::STATES)],
            'zipcode' => ['nullable', 'string', 'max:10', 'regex:/^\d{5}(-\d{4})?$/'],
        ];
        if ($this->isMethod('post')) {
            $rules += [
                'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_.]+$/'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'sendInvite' => ['nullable', 'boolean'],
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => "Enter the customer's name",
            'name.min' => "Enter the customer's name",
            'name.max' => 'At most 80 characters',
            'phone.required' => 'Enter a phone number',
            'address.max' => 'At most 160 characters',
            'city.max' => 'At most 80 characters',
            'state.max' => 'At most 50 characters',
            'state.in' => 'Pick a state from the list',
            'zipcode.max' => 'At most 10 characters',
            'zipcode.regex' => 'Enter a 5-digit ZIP code',
            'username.required' => 'At least 3 characters',
            'username.min' => 'At least 3 characters',
            'username.max' => 'At most 30 characters',
            'username.regex' => 'Letters, numbers, dots and underscores only',
            'email.required' => 'Enter a valid email address',
            'email.email' => 'Enter a valid email address',
            'email.max' => 'At most 255 characters',
        ];
    }

    public function data(): CustomerData
    {
        $digits = PhoneRule::national((string) $this->input('phone'));

        return new CustomerData(
            name: (string) $this->input('name'),
            phone: sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6)),
            address: $this->text('address'),
            city: $this->text('city'),
            state: $this->text('state'),
            zipcode: $this->text('zipcode'),
            username: $this->isMethod('post') ? (string) $this->input('username') : null,
            email: $this->isMethod('post') ? (string) $this->input('email') : null,
            sendInvite: $this->boolean('sendInvite', true),
        );
    }
}
