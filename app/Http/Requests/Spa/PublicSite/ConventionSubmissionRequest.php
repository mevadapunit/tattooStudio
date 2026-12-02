<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use App\Domain\PublicSite\DTOs\ConventionInput;

/**
 * POST /spa-api/public/convention (multipart: the fields plus `banner`): "Submit New Event"
 * (ConventionSubmissionController@store rules; tattoome-next conventionBody messages).
 */
final class ConventionSubmissionRequest extends PublicFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['consent' => filter_var($this->input('consent'), FILTER_VALIDATE_BOOLEAN)]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'contactPerson' => ['required', 'string', 'max:80'],
            'contactEmail' => ['required', 'string', 'max:100', 'email'],
            'phoneNumber' => ['nullable', 'string', 'max:25', $this->phoneRule()],
            'eventName' => ['required', 'string', 'max:120'],
            'eventId' => ['nullable', 'string', 'max:50'],
            'eventLocationName' => ['nullable', 'string', 'max:120'],
            'streetAddress' => ['required', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:50'],
            'zip' => ['required', 'string', 'max:10'],
            'eventStartDate' => ['required', 'date_format:Y-m-d'],
            'eventEndDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:eventStartDate'],
            'eventDescription' => ['required', 'string', 'max:2000'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'eventWebsite' => ['nullable', 'string', 'max:255'],
            'tickets' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:100', 'email'],
            'boothInformation' => ['nullable', 'string', 'max:5000'],
            'numberOfArtists' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'numberOfVendors' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'banner' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'max:2048'],
            'consent' => ['accepted'],
        ] + $this->spamRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'contactPerson.required' => 'The contact person field is required.',
            'contactEmail.required' => 'The contact email field is required.',
            'contactEmail.email' => 'Please enter a valid email address.',
            'contactEmail.max' => 'The email may not be greater than 100 characters.',
            'eventName.required' => 'The event name field is required.',
            'streetAddress.required' => 'The street address field is required.',
            'city.required' => 'The city field is required.',
            'state.required' => 'The state field is required.',
            'zip.required' => 'The zip code field is required.',
            'eventStartDate.required' => 'The event start date field is required.',
            'eventStartDate.date_format' => 'The event start date field is required.',
            'eventEndDate.required' => 'The event end date field is required.',
            'eventEndDate.date_format' => 'The event end date field is required.',
            'eventEndDate.after_or_equal' => 'The event end date must be on or after the event start date.',
            'eventDescription.required' => 'The event description field is required.',
            'eventDescription.max' => 'The event description may not be greater than 2000 characters.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email may not be greater than 100 characters.',
            'numberOfArtists.integer' => 'Enter a whole number.',
            'numberOfVendors.integer' => 'Enter a whole number.',
            'numberOfArtists.min' => 'This field must be at least 0.',
            'numberOfVendors.min' => 'This field must be at least 0.',
            'numberOfArtists.max' => 'This number is too large.',
            'numberOfVendors.max' => 'This number is too large.',
            'banner.required' => 'The event banner field is required.',
            'banner.file' => 'The event banner field is required.',
            'banner.mimetypes' => 'The event banner must be a file of type: jpeg, png, jpg.',
            'banner.max' => 'The event banner may not be greater than 2MB.',
            'consent.accepted' => 'You must consent to the terms.',
            '*.max' => 'This field may not be greater than :max characters.',
        ] + $this->spamMessages();
    }

    public function toInput(): ConventionInput
    {
        $int = fn (string $k): ?int => $this->validated($k) === null || $this->validated($k) === '' ? null : (int) $this->validated($k);
        $float = fn (string $k): ?float => $this->validated($k) === null || $this->validated($k) === '' ? null : (float) $this->validated($k);
        $email = $this->optional('email');

        return new ConventionInput(
            contactPerson: trim((string) $this->validated('contactPerson')),
            contactEmail: strtolower(trim((string) $this->validated('contactEmail'))),
            phoneNumber: $this->digits($this->optional('phoneNumber')),
            eventName: trim((string) $this->validated('eventName')),
            eventId: $this->optional('eventId'),
            eventLocationName: $this->optional('eventLocationName'),
            streetAddress: trim((string) $this->validated('streetAddress')),
            city: trim((string) $this->validated('city')),
            state: trim((string) $this->validated('state')),
            zip: trim((string) $this->validated('zip')),
            eventStartDate: (string) $this->validated('eventStartDate'),
            eventEndDate: (string) $this->validated('eventEndDate'),
            eventDescription: trim((string) $this->validated('eventDescription')),
            facebook: $this->optional('facebook'),
            instagram: $this->optional('instagram'),
            eventWebsite: $this->optional('eventWebsite'),
            tickets: $this->optional('tickets'),
            email: $email !== null ? strtolower($email) : null,
            boothInformation: $this->optional('boothInformation'),
            numberOfArtists: $int('numberOfArtists'),
            numberOfVendors: $int('numberOfVendors'),
            latitude: $float('latitude'),
            longitude: $float('longitude'),
            banner: $this->file('banner'),
        );
    }
}
