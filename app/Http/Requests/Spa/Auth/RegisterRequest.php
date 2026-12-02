<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Auth;

use App\Domain\Auth\Exceptions\AuthFailure;
use App\Domain\Auth\Support\AuthRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** POST /auth/register (customerRegisterSchema + CAPTCHA). */
final class RegisterRequest extends SpaFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normaliseEmail('email');
        $this->merge(['phone' => preg_replace('/\D/', '', (string) $this->input('phone'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:50'],
            'lastName' => ['required', 'string', 'max:50'],
            'username' => AuthRules::username(),
            'email' => AuthRules::email(),
            'phone' => ['required', 'regex:/^1?\d{10}$/'],
            'state' => ['required', 'string', 'min:2', 'max:50'],
            'zipcode' => ['required', 'regex:/^\d{5}$/'],
            'dob' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'sex' => ['required', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'leadSourceId' => ['required', 'integer', 'exists:lead_source,id'],
            'otherLeadSource' => ['nullable', 'string', 'max:255'],
            'password' => AuthRules::password(),
            'confirmPassword' => ['required', 'string', 'max:200', 'same:password'],
            'acceptTerms' => ['accepted'],
            'captchaId' => ['required', 'string'],
            'captchaAnswer' => ['required'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AuthRules::messages() + [
            'phone.required' => 'Enter a valid mobile number',
            'phone.regex' => 'Enter a valid mobile number',
            'state.required' => 'Select your state',
            'state.min' => 'Select your state',
            'zipcode.required' => 'Enter a 5-digit ZIP code',
            'zipcode.regex' => 'Enter a 5-digit ZIP code',
            'dob.required' => 'You must be at least 18 years old',
            'dob.date' => 'You must be at least 18 years old',
            'dob.before_or_equal' => 'You must be at least 18 years old',
            'sex.required' => 'Select an option',
            'sex.in' => 'Select an option',
            'leadSourceId.required' => 'Tell us how you heard about us',
            'leadSourceId.integer' => 'Tell us how you heard about us',
            'leadSourceId.exists' => 'Tell us how you heard about us',
        ];
    }

    /** Lead source "Other" (matched by name: the legacy form checked the wrong id). */
    public function isOtherLeadSource(): bool
    {
        $name = DB::table('lead_source')->where('id', $this->integer('leadSourceId'))->value('lead_source_name');

        return strtolower(trim((string) $name)) === 'other';
    }

    public function assertOtherLeadSource(): void
    {
        if ($this->isOtherLeadSource() && trim((string) $this->input('otherLeadSource')) === '') {
            throw AuthFailure::field('otherLeadSource', 'Tell us where you heard about us');
        }
    }
}
