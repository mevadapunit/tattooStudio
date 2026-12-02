<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\AuthPolicy;
use App\Domain\Auth\Services\AttemptLimiter;
use App\Domain\Auth\Services\LoginAttemptLimiter;
use App\Domain\Auth\Services\SessionAuthenticator;
use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Psr\Log\LoggerInterface;

/**
 * Front-desk sign-in: the studio email the artist set + the Studio Admin password. Several artists can
 * share one studio email; the password decides whose dashboard opens.
 */
final class AttemptStudioAdminLogin
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly LoginAttemptLimiter $ipLimiter,
        private readonly AttemptLimiter $limiter,
        private readonly SessionAuthenticator $sessions,
        private readonly LoggerInterface $log,
    ) {}

    public function handle(Request $request, string $email, string $password): User
    {
        $ip = (string) $request->ip();
        $this->ipLimiter->assertIpAllowed($ip);
        $this->limiter->assertUnder("studio:fail:{$email}", AuthPolicy::STUDIO_MAX_FAILURES, 'Too many failed attempts for this studio email. Please wait and try again.');

        $match = ArtistData::query()->whereRaw('LOWER(shop_email) = ?', [$email])
            ->whereNotNull('shop_password')
            ->get()
            ->first(fn (ArtistData $row): bool => $this->hasher->check($password, (string) $row->shop_password));

        if (! $match) {
            $this->ipLimiter->recordIpFailure($ip);
            $this->limiter->record("studio:fail:{$email}", AuthPolicy::IP_WINDOW);
            $this->log->info("Studio Admin login failed for {$email}");
            throw ValidationException::withMessages(['email' => 'Invalid Studio Admin email or password.']);
        }

        $artist = User::query()->whereKey($match->artist_id)->where('type', 'artist')->first();
        $problem = match (true) {
            ! $artist || (string) $artist->status !== '1' => 'This artist account is not active. Please contact the artist.',
            (int) $artist->account_hold === 1 => 'This artist account is on hold. Please contact the artist.',
            $artist->artist_verified !== 'Verified' => 'The artist has not finished setting up their account yet. Please ask the artist to complete it first.',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['email' => $problem]);
        }

        $this->sessions->signInStudioAdmin($request, $artist, $email);
        $this->log->info("Studio Admin login for artist #{$artist->id} ({$email})");

        return $artist;
    }
}
