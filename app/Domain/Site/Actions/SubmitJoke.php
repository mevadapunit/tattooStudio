<?php

declare(strict_types=1);

namespace App\Domain\Site\Actions;

use App\core\notification\NotificationInterface;
use App\Domain\Site\Exceptions\SiteRuleViolation;
use App\Mail\ContactAdminMail;
use App\Mail\ContactThankYouMail;
use App\Models\ContactUs;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * tattoome.net/jokes "Funny Submittal" (tattoome-next POST /public/site/joke): lands in the contact inbox
 * (Admin › Contact) marked as a joke, with the contact form's emails and the admin notification.
 */
final class SubmitJoke
{
    private const PER_EMAIL_PER_DAY = 5;

    public function __construct(private readonly NotificationInterface $notifications) {}

    public function handle(string $firstName, string $lastName, string $email, string $message): void
    {
        $key = 'site-joke:'.strtolower($email);
        $count = (int) Cache::get($key, 0);
        if ($count >= self::PER_EMAIL_PER_DAY) {
            throw new SiteRuleViolation(429, 'RATE_LIMITED', "You've already sent us several jokes today. Thanks, we'll review them soon.");
        }
        Cache::put($key, $count + 1, now()->addDay());

        $fullName = trim("{$firstName} {$lastName}");
        $text = '[Funny Submittal, Jokes page] '.(trim($message) !== '' ? trim($message) : '(no message)');
        $row = ['vFullName' => $fullName, 'vEmail' => $email, 'vPhone' => '', 'tMessage' => $text, 'eUserType' => 'customer'];
        ContactUs::query()->create($row);

        Mail::to($email)->send(new ContactThankYouMail($fullName));
        $admin = config('mail.admin_address', env('ADMIN_EMAIL'));
        if (is_string($admin) && filter_var($admin, FILTER_VALIDATE_EMAIL)) {
            Mail::to($admin)->send(new ContactAdminMail(['vPhone' => '—'] + $row));
        }
        $this->notifications->createNotification([
            'receiver_id' => 1,
            'sender_id' => null,
            'title' => 'New Funny Submittal',
            'message' => e(Str::limit("{$fullName} · {$email}: {$message}", 300)),
            'eRead' => false,
            'created_at' => now('America/Los_Angeles'),
        ]);
    }
}
