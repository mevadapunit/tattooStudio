<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People\Artists;

use App\Domain\People\DTOs\SalesUserData;
use App\Domain\People\Services\AccountAvailability;
use App\Domain\People\Support\Phone;
use Illuminate\Validation\Validator;

/** POST /sales: name, username, email, phone, optional password (blank = email a set-password link). */
final class SalesStoreRequest extends SalesAccessRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'username' => trim((string) $this->input('username')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => Phone::digits((string) $this->input('phone')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_.]+$/'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^1?\d{10}$/'],
            ...SalesUpdateRequest::passwordRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter a full name',
            'name.min' => 'Enter a full name',
            'name.max' => 'At most 80 characters',
            'username.required' => 'At least 3 characters',
            'username.min' => 'At least 3 characters',
            'username.max' => 'At most 30 characters',
            'username.regex' => 'Letters, numbers, dots and underscores only',
            'email.required' => 'Enter a valid email address',
            'email.email' => 'Enter a valid email address',
            'email.max' => 'At most 255 characters',
            'phone.required' => 'Enter a phone number',
            'phone.regex' => "This isn't a valid phone number for United States. Check the area code and digits.",
            ...SalesUpdateRequest::passwordMessages(),
        ];
    }

    /** Email and username are unique across every account type. */
    public function after(): array
    {
        return [function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $availability = app(AccountAvailability::class);
            if ($m = $availability->emailProblem((string) $this->input('email'))) {
                $v->errors()->add('email', $m);
            }
            if ($m = $availability->usernameProblem((string) $this->input('username'))) {
                $v->errors()->add('username', $m);
            }
        }];
    }

    public function data(): SalesUserData
    {
        return new SalesUserData(
            (string) $this->input('name'),
            substr((string) $this->input('phone'), -10),
            $this->text('password'),
            (string) $this->input('username'),
            (string) $this->input('email'),
        );
    }
}
