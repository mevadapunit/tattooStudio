<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Actions;

use App\Domain\PublicSite\DTOs\ContactMessageInput;
use App\Domain\PublicSite\Exceptions\PublicFormRejected;
use App\Domain\PublicSite\Services\AdminNotifier;
use App\Domain\PublicSite\Services\SubmissionLimiter;
use App\Mail\ContactAdminMail;
use App\Mail\ContactThankYouMail;
use App\Models\ContactUs;

/** ContactUsController@store: the row (Admin › Contact inbox), thank-you mail, admin mail and bell notification. */
final class SubmitContactMessage
{
    public function __construct(private readonly SubmissionLimiter $limiter, private readonly AdminNotifier $admin) {}

    public function handle(ContactMessageInput $in): ContactUs
    {
        $adminEmail = $this->admin->adminAddress()
            ?? throw PublicFormRejected::unavailable('The contact form is not available right now. Please email info@tattoome.net.');
        $this->limiter->hit('contact', $in->email, 5, "You've already sent us several messages today. We'll get back to you soon.");

        $row = [
            'vFullName' => $in->fullName,
            'vEmail' => $in->email,
            'vPhone' => preg_replace('/\D/', '', $in->phone),
            'tMessage' => $in->message,
            'eUserType' => $in->userType->value,
        ];
        $message = ContactUs::query()->create($row);

        $this->admin->send($in->email, new ContactThankYouMail($in->fullName));
        $this->admin->send($adminEmail, new ContactAdminMail(['vPhone' => $in->phone] + $row));
        $this->admin->notify('New Contact Form Submission', $this->describe($in));

        return $message;
    }

    /** ContactUsController::buildContactNotificationDescription (visitor input escaped). */
    private function describe(ContactMessageInput $in): string
    {
        return '<strong>New Contact Form Submission</strong><br><br>'
            .'<strong>Name:</strong> '.e($in->fullName).'<br>'
            .'<strong>Type:</strong> '.e($in->userType->label()).'<br>'
            .'<strong>Email:</strong> '.e($in->email).'<br>'
            .'<strong>Phone:</strong> '.e($in->phone).'<br>'
            .'<strong>Message:</strong> '.e($in->message).'<br>';
    }
}
