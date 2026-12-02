<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Services;

use App\core\notification\NotificationInterface;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Admin side of a public form: the bell notification (admin user 1, as the Blade controllers did) and admin emails. */
final class AdminNotifier
{
    private const TZ = 'America/Los_Angeles';

    public function __construct(private readonly NotificationInterface $notifications) {}

    public function notify(string $title, string $message): void
    {
        $this->notifications->createNotification([
            'receiver_id' => 1,
            'sender_id' => null,
            'title' => $title,
            'message' => $message,
            'eRead' => false,
            'created_at' => now(self::TZ),
        ]);
    }

    /** ADMIN_EMAIL (contact / conventions in Laravel), or null when it is not configured. */
    public function adminAddress(): ?string
    {
        $address = config('mail.admin_address', env('ADMIN_EMAIL'));

        return is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    /** Every admin user (Laravel mailed these for advertise requests). */
    public function mailAdminUsers(Mailable $mail): void
    {
        foreach (User::query()->where('type', 'admin')->pluck('email') as $email) {
            $this->send((string) $email, clone $mail);
        }
    }

    public function send(string $to, Mailable $mail): void
    {
        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('public form mail skipped', ['to' => $to, 'mail' => $mail::class, 'error' => $e->getMessage()]);
        }
    }
}
