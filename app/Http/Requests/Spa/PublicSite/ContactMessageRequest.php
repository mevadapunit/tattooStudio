<?php

declare(strict_types=1);

namespace App\Http\Requests\Spa\PublicSite;

use App\Domain\PublicSite\DTOs\ContactMessageInput;
use App\Domain\PublicSite\Enums\ContactUserType;

/** POST /spa-api/public/contact: the "Contact us" form (ContactUsController@store rules and messages). */
final class ContactMessageRequest extends PublicFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'userType' => ['required', 'in:customer,artist'],
            'fullName' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'max:50', 'email'],
            'phone' => ['required', 'string', 'max:25', $this->phoneRule()],
            'message' => ['required', 'string', 'max:2000'],
        ] + $this->spamRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'userType.*' => 'Please select a user type.',
            'fullName.required' => 'The full name field is required.',
            'fullName.max' => 'The full name may not be greater than 30 characters.',
            'email.required' => 'The email field is required.',
            'email.max' => 'The email may not be greater than 50 characters.',
            'email.email' => 'Please enter a valid email address.',
            'phone.required' => 'The phone number field is required.',
            'message.required' => 'The message field is required.',
            'message.max' => 'This field may not be greater than 2000 characters.',
        ] + $this->spamMessages();
    }

    public function toInput(): ContactMessageInput
    {
        return new ContactMessageInput(
            userType: ContactUserType::from((string) $this->validated('userType')),
            fullName: trim((string) $this->validated('fullName')),
            email: strtolower(trim((string) $this->validated('email'))),
            phone: (string) $this->digits((string) $this->validated('phone')),
            message: trim((string) $this->validated('message')),
        );
    }
}
