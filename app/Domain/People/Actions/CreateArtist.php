<?php

declare(strict_types=1);

namespace App\Domain\People\Actions;

use App\Domain\Auth\Services\PasswordInvites;
use App\Domain\People\DTOs\NewArtistData;
use App\Models\Artist;
use App\Models\ArtistData;
use App\Models\Subscription;
use App\Models\SubscriptionSuccessLog;
use App\Models\TimeTable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Admin / sales "Create artist": the account, profile and hours, the free 2-month Limited plan, the
 * referral link-up and a set-password invite (a password is never emailed).
 */
final class CreateArtist
{
    /** Legacy plan id of the free "Limited" plan. */
    private const FREE_PLAN_ID = 4;

    public function __construct(
        private readonly LinkReferralForNewArtist $linkReferral,
        private readonly PasswordInvites $invites,
    ) {}

    /** @return array{artist: User, referralLinked: bool} */
    public function handle(NewArtistData $input, User $creator, bool $creatorIsSales): array
    {
        $artist = DB::transaction(function () use ($input, $creator, $creatorIsSales): User {
            $artist = new User;
            $artist->forceFill($input->profile->userColumns() + [
                'name' => $input->name,
                'username' => $input->username,
                'email' => $input->email,
                // Without a password the account can't be signed into until the invite is used.
                'password' => Hash::make($input->password ?? Str::random(40)),
                'type' => 'artist',
                'status' => 1,
                'created_by' => $creatorIsSales ? $creator->id : 0,
            ])->save();

            Artist::query()->create(['user_id' => $artist->id, 'email' => $artist->email, 'status' => 1]);

            $data = new ArtistData;
            $data->forceFill(['artist_id' => $artist->id] + $input->profile->artistDataColumns() + [
                'introduction_video_type' => $input->profile->introVideoType === 'LINK' ? 'link' : null,
                'introduction_video' => $input->profile->introVideoType === 'LINK' ? $input->profile->introVideoLink : null,
            ])->save();

            TimeTable::query()->create(['user_id' => $artist->id] + $input->profile->timetableColumns());
            $this->grantFreePlan($artist->id);

            return $artist;
        });

        $referral = $this->linkReferral->handle($artist);
        if ($input->password === null) {
            try {
                $this->invites->send($artist, 'artist');
            } catch (Throwable $e) {
                Log::warning('Artist set-password invite not sent: '.$e->getMessage());
            }
        }

        return ['artist' => $artist->fresh(['artistData', 'timeData', 'createdBy']) ?? $artist, 'referralLinked' => $referral !== null];
    }

    private function grantFreePlan(int $artistId): void
    {
        $start = now('America/Los_Angeles');
        $subscription = Subscription::query()->create([
            'user_id' => $artistId,
            'subscription_id' => self::FREE_PLAN_ID,
            'subscription_plan' => 0,
            'plan_name' => 'Limited',
            'status' => 'Active',
            'is_plan_active' => 1,
            'subscription_date' => $start,
            'expires_at' => $start->copy()->addMonths(2),
        ]);
        SubscriptionSuccessLog::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $artistId,
            'stripe_customer_id' => null,
            'stripe_payment_intent_id' => null,
            'plan_name' => 'Limited',
            'amount_paid' => 0,
            'paid_at' => now('America/Los_Angeles'),
        ]);
    }
}
