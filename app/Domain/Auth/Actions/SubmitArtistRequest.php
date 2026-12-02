<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Exceptions\AuthFailure;
use App\Mail\ArtistAccountRequestMail;
use App\Models\ArtistAccountRequest;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Psr\Log\LoggerInterface;

/** /join-as-artist: saves the artist account request and emails every admin. */
final class SubmitArtistRequest
{
    public function __construct(private readonly Mailer $mail, private readonly LoggerInterface $log) {}

    /** @param array<string, mixed> $data validated ArtistRequestRequest data */
    public function handle(array $data): ArtistAccountRequest
    {
        $existing = User::query()->where('email', $data['email'])->where('type', '!=', 'customer')->first();
        if ($existing) {
            throw AuthFailure::field('email', 'This email is already registered as a '.ucfirst((string) $existing->type).' account.');
        }
        if (Sales::query()->where('email', $data['email'])->exists()) {
            throw AuthFailure::field('email', 'This email is already registered in Sales table.');
        }
        if (User::query()->where('username', $data['username'])->exists()) {
            throw AuthFailure::field('username', 'This username is taken');
        }

        $row = ArtistAccountRequest::query()->create([
            'first_name' => trim($data['firstName']),
            'last_name' => trim($data['lastName']),
            'username' => trim($data['username']),
            'email' => $data['email'],
            'phone' => trim($data['phone']),
            'instagram' => trim($data['instagram']),
            'shop_address' => $data['shopAddress'] ?? null,
            'referred_by' => $data['referredBy'] ?? null,
            'referred_email' => $data['referredEmail'] ?? null,
        ]);
        try {
            foreach (User::query()->where('type', 'admin')->get() as $admin) {
                $this->mail->to($admin->email)->send(new ArtistAccountRequestMail($row, 'new'));
            }
        } catch (\Throwable $e) {
            $this->log->error('Artist request email failed: '.$e->getMessage());
        }

        return $row;
    }
}
