<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\People;

use App\Domain\People\Support\ArtistProfileFields;
use App\Http\Middleware\SpaAuthenticate;
use App\Policies\ArtistFormPolicy;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * The artist profile form (tattoome-next artistProfileSchema): rules and messages shared by create,
 * edit and the artist's own Shop profile. JSON body with camelCase keys.
 */
abstract class ArtistProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->digits($this->input('phone')),
            'zellePhone' => $this->digits($this->input('zellePhone')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $text = fn (int $max, bool $required = false): array => [$required ? 'required' : 'nullable', 'string', 'max:'.$max];
        $url = fn (int $max): array => ['nullable', 'string', 'max:'.$max, 'regex:#^https?://\S+$#i'];
        $rules = [
            'phone' => ['required', $this->phoneRule()],
            'yearsInTrade' => ['required', 'numeric', 'integer', 'min:0', 'max:80'],
            'address' => $text(160, true),
            'address2' => $text(160),
            'country' => $text(60, true),
            'state' => $text(50, true),
            'city' => $text(80, true),
            'zipcode' => ['required', 'string', 'max:10', 'regex:/^\d{5}(-\d{4})?$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'hourlyRate' => ['required', 'numeric', 'min:0', 'max:10000'],
            'shopPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'ccFees' => ['required', Rule::in(ArtistProfileFields::CC_FEES)],
            'ccFeesPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'shopName' => $text(80, true),
            'shopEmail' => ['required', 'string', 'email', 'max:255'],
            'shopWebsite' => $url(500),
            'depositAmount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'zelleEmail' => ['nullable', 'string', 'email', 'max:255'],
            'zellePhone' => ['nullable', $this->phoneRule()],
            'paypalName' => $text(80),
            'paymentMethods' => ['required', 'array', 'min:1'],
            'paymentMethods.*' => [Rule::in(ArtistProfileFields::PAYMENT_METHODS)],
            'specialties' => ['required', 'array', 'min:1', 'max:5', fn (string $a, mixed $v, Closure $fail) => is_array($v) && count($v) !== count(array_unique($v)) ? $fail('Please select unique specialties') : null],
            'specialties.*' => ['integer', 'exists:styles,id'],
            'amenities' => ['required', 'array'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [Rule::in(ArtistProfileFields::LANGUAGES)],
            'wontDo' => ['nullable', 'array'],
            'wontDo.*' => [Rule::in(ArtistProfileFields::WONT_DO)],
            'uniqueOfferings' => ['nullable', 'array'],
            'uniqueOfferings.*' => [Rule::in(ArtistProfileFields::UNIQUE_OFFERINGS)],
            'instaHandle' => $text(255),
            'facebookHandle' => $text(255),
            'youtubeHandle' => $text(255),
            'twitterHandle' => $text(255),
            'googleMapUrl' => $url(2000),
            'yelpUrl' => $url(500),
            'introVideoType' => ['nullable', Rule::in(['UPLOAD', 'LINK'])],
            'introVideoLink' => ['nullable', 'required_if:introVideoType,LINK', 'string', 'max:2000'],
            'matterportVirtualTour' => $text(5000),
            'bbpExpiration' => ['nullable', 'date_format:Y-m-d'],
            'licenseExpiration' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'hours' => ['required', 'array'],
        ];
        foreach (array_keys(ArtistProfileFields::AMENITIES) as $key) {
            $rules["amenities.{$key}"] = ['required', 'boolean'];
        }
        foreach (array_keys(ArtistProfileFields::DAYS) as $day) {
            $rules["hours.{$day}.closed"] = ['required', 'boolean'];
            $rules["hours.{$day}.from"] = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'];
            $rules["hours.{$day}.to"] = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/', function (string $a, mixed $v, Closure $fail) use ($day): void {
                $h = (array) $this->input("hours.{$day}");
                if (! filter_var($h['closed'] ?? false, FILTER_VALIDATE_BOOLEAN) && (string) ($h['from'] ?? '') >= (string) $v) {
                    $fail('Closing time must be after opening time');
                }
            }];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $tooLong = fn (int $n): string => "At most {$n} characters";
        $messages = [
            'phone.required' => 'Enter a phone number',
            'yearsInTrade.required' => 'Years in trade must be a number',
            'yearsInTrade.numeric' => 'Years in trade must be a number',
            'yearsInTrade.integer' => 'Whole years only',
            'yearsInTrade.min' => "Can't be negative",
            'yearsInTrade.max' => 'That seems too high',
            'address.required' => 'Enter the street address',
            'address.max' => $tooLong(160),
            'address2.max' => $tooLong(160),
            'country.required' => 'Enter the country',
            'country.max' => $tooLong(60),
            'state.required' => 'Choose a state',
            'state.max' => $tooLong(50),
            'city.required' => 'Enter the city',
            'city.max' => $tooLong(80),
            'zipcode.required' => 'Enter a 5-digit ZIP code',
            'zipcode.regex' => 'Enter a 5-digit ZIP code',
            'zipcode.max' => $tooLong(10),
            'shopPercentage.*' => 'Shop percentage must be between 0 and 100',
            'ccFeesPercentage.*' => 'Card fee percentage must be between 0 and 100',
            'ccFees.*' => 'Choose who pays credit card fees',
            'shopName.required' => 'Enter the shop name',
            'shopName.max' => $tooLong(80),
            'shopEmail.*' => 'Enter a valid email address',
            'zelleEmail.*' => 'Enter a valid email address',
            'shopWebsite.regex' => 'Enter a full URL starting with https://',
            'shopWebsite.max' => $tooLong(500),
            'googleMapUrl.regex' => 'Enter a full URL starting with https://',
            'googleMapUrl.max' => $tooLong(2000),
            'yelpUrl.regex' => 'Enter a full URL starting with https://',
            'yelpUrl.max' => $tooLong(500),
            'paypalName.max' => $tooLong(80),
            'paymentMethods.*' => 'Select at least one payment option',
            'specialties.required' => 'Choose at least one specialty',
            'specialties.min' => 'Choose at least one specialty',
            'specialties.max' => 'Choose up to 5 specialties',
            'specialties.*.exists' => 'Choose at least one specialty',
            'languages.*' => 'Select at least one language',
            'instaHandle.max' => $tooLong(255),
            'facebookHandle.max' => $tooLong(255),
            'youtubeHandle.max' => $tooLong(255),
            'twitterHandle.max' => $tooLong(255),
            'introVideoLink.required_if' => 'Paste the video link or embed code',
            'introVideoLink.max' => $tooLong(2000),
            'matterportVirtualTour.max' => $tooLong(5000),
            'bbpExpiration.date_format' => 'Pick a valid date',
            'licenseExpiration.regex' => 'Pick the month and year',
            'hours.*.from.*' => 'Use HH:MM',
            'hours.*.to.required' => 'Use HH:MM',
            'hours.*.to.regex' => 'Use HH:MM',
        ];
        foreach (['hourlyRate' => ['Hourly rate', 10000], 'depositAmount' => ['Default deposit', 100000]] as $key => [$label]) {
            $messages["{$key}.required"] = "{$label} must be a number";
            $messages["{$key}.numeric"] = "{$label} must be a number";
            $messages["{$key}.min"] = "{$label} can't be negative";
            $messages["{$key}.max"] = "{$label} is too large";
        }

        return $messages;
    }

    protected function policy(): ArtistFormPolicy
    {
        return app(ArtistFormPolicy::class);
    }

    /** Policy decision → 403 / 404 in the SPA's error shape. */
    protected function decide(Response $response): bool
    {
        if ($response->allowed()) {
            return true;
        }
        $status = $response->status() ?? 403;
        throw new HttpResponseException(SpaAuthenticate::error($status, $status === 404 ? 'NOT_FOUND' : 'FORBIDDEN', (string) ($response->message() ?: 'You can\'t do that.')));
    }

    /** US numbers, stored as 10 digits like the rest of the app (a leading 1 is dropped). */
    private function digits(mixed $value): ?string
    {
        $d = preg_replace('/\D/', '', (string) $value) ?? '';
        if (strlen($d) === 11 && str_starts_with($d, '1')) {
            $d = substr($d, 1);
        }

        return $d === '' ? null : $d;
    }

    private function phoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $len = strlen((string) $value);
            if ($len < 10) {
                $fail('This number is too short for United States (10 digits)');
            } elseif ($len > 10) {
                $fail('This number is too long for United States (10 digits)');
            }
        };
    }
}
