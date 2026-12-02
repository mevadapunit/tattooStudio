<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\DTOs\SalesUserData;
use App\Domain\People\Support\Phone;
use App\Domain\People\Support\StaffPassword;

/** PUT /sales/{id}: name, phone, optional new password (username and email can't change). */
final class SalesUpdateRequest extends SalesAccessRequest
{
    /** @return array<string, list<mixed>> */
    public static function passwordRules(): array
    {
        return ['password' => ['nullable', 'string', StaffPassword::rule()]];
    }

    /** @return array<string, string> */
    public static function passwordMessages(): array
    {
        return [];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name')), 'phone' => Phone::digits((string) $this->input('phone'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'regex:/^1?\d{10}$/'],
            ...self::passwordRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter a full name',
            'name.min' => 'Enter a full name',
            'name.max' => 'At most 80 characters',
            'phone.required' => 'Enter a phone number',
            'phone.regex' => "This isn't a valid phone number for United States. Check the area code and digits.",
            ...self::passwordMessages(),
        ];
    }

    public function data(): SalesUserData
    {
        return new SalesUserData((string) $this->input('name'), substr((string) $this->input('phone'), -10), $this->text('password'));
    }
}
