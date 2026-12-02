<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\Money;

/** 1099 report: year + optional artist; the email action also takes an address. */
final class Report1099Request extends MoneyRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['year' => ['nullable', 'integer', 'min:2000', 'max:2100'], 'artistId' => ['nullable', 'integer', 'min:1']];
        if ($this->isMethod('POST')) {
            $rules['year'] = ['required', 'integer', 'min:2000', 'max:2100'];
            if ($this->routeIs('*.email')) {
                $rules['email'] = ['required', 'email', 'max:190'];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.required' => 'Enter an email address', 'email.email' => 'Enter a valid email address'];
    }
}
