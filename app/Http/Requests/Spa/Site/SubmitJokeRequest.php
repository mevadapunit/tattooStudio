<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Site;

use Illuminate\Foundation\Http\FormRequest;

/** POST /spa-api/site/joke (public; throttled): the Jokes page "Funny Submittal" form. */
final class SubmitJokeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:30'],
            'lastName' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:50'],
            'message' => ['nullable', 'string', 'max:5000'],
            'website' => ['nullable', 'string', 'max:200'],
            'captchaId' => ['required', 'string', 'max:40'],
            'captchaAnswer' => ['required', 'string', 'max:3'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'firstName.required' => 'The first name field is required.',
            'firstName.max' => 'The first name may not be greater than 30 characters.',
            'lastName.required' => 'The last name field is required.',
            'lastName.max' => 'The last name may not be greater than 30 characters.',
            'email.required' => 'The email field is required.',
            'email.email' => 'Please enter a valid email address.',
            'captchaAnswer.required' => 'This field is required.',
        ];
    }

    /** Honeypot: only bots fill it. */
    public function isSpam(): bool
    {
        return trim((string) $this->input('website', '')) !== '';
    }
}
