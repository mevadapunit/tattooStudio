<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use App\Domain\PublicSite\DTOs\AdvertiseInput;

/**
 * POST /spa-api/public/advertise (multipart: the fields plus `image`): "Advertise here"
 * (Admin\AdvertiseController@store rules; tattoome-next advertiseBody messages).
 */
final class AdvertiseRequestRequest extends PublicFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['consent' => filter_var($this->input('consent'), FILTER_VALIDATE_BOOLEAN)]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $url = ['string', 'max:500', 'url', 'regex:/^https?:\/\//i'];

        return [
            'companyName' => ['nullable', 'string', 'max:80'],
            'contactPerson' => ['required', 'string', 'max:80'],
            'companyWebsite' => ['nullable', ...$url],
            'email' => ['required', 'string', 'max:255', 'email'],
            'phone' => ['nullable', 'string', 'max:25', $this->phoneRule()],
            'description' => ['required', 'string', 'max:2000'],
            'link' => ['required', ...$url],
            'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/gif', 'max:10240'],
            'consent' => ['accepted'],
        ] + $this->spamRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'contactPerson.required' => 'The contact person field is required.',
            'companyWebsite.url' => 'The website must be a valid URL.',
            'companyWebsite.regex' => 'The website must be a valid URL.',
            'email.required' => 'The email field is required.',
            'email.email' => 'Please enter a valid email address.',
            'description.required' => 'The description field is required.',
            'link.required' => 'The link field is required.',
            'link.url' => 'The link must be a valid URL.',
            'link.regex' => 'The link must be a valid URL.',
            'image.required' => 'The image field is required.',
            'image.file' => 'The image field is required.',
            'image.mimetypes' => 'The image must be a file of type: jpeg, png, jpg, gif.',
            'image.max' => 'The image may not be greater than 10MB.',
            'consent.accepted' => 'The consent field must be accepted.',
            '*.max' => 'This field may not be greater than :max characters.',
        ] + $this->spamMessages();
    }

    public function toInput(): AdvertiseInput
    {
        return new AdvertiseInput(
            companyName: $this->optional('companyName'),
            contactPerson: trim((string) $this->validated('contactPerson')),
            companyWebsite: $this->optional('companyWebsite'),
            email: strtolower(trim((string) $this->validated('email'))),
            phone: $this->digits($this->optional('phone')),
            description: trim((string) $this->validated('description')),
            link: trim((string) $this->validated('link')),
            image: $this->file('image'),
        );
    }
}
