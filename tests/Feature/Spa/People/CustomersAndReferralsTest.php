<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\People;

use App\Domain\People\Support\ReferralToken;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Admin › Customers, Studio › Customers, Referrals and the public /referral/:token page. */
final class CustomersAndReferralsTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        Mail::fake();
    }

    public function test_admin_customers_are_admin_only_and_validated(): void
    {
        $this->getJson('/spa-api/admin/customers')->assertUnauthorized();
        $this->actingAs($this->makeUser('artist'), 'artists')->getJson('/spa-api/admin/customers')->assertForbidden();

        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/customers')->assertOk();
        $this->getJson("/spa-api/admin/customers/{$customer->id}")->assertOk();
        $this->postJson('/spa-api/admin/customers', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'username', 'email']);
    }

    public function test_artist_sees_only_their_own_clients(): void
    {
        $artist = $this->makeUser('artist');
        $mine = $this->makeUser('customer');
        $theirs = $this->makeUser('customer');
        $this->makeAppointment($artist, $mine);
        $this->makeAppointment($this->makeUser('artist'), $theirs);

        $this->actingAs($artist, 'artists');
        $ids = collect($this->getJson('/spa-api/customers?view=all')->assertOk()->json('data'))->pluck('id');
        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($theirs->id, $ids);
        $this->getJson("/spa-api/customers/{$mine->id}")->assertOk();
        $this->getJson("/spa-api/customers/{$theirs->id}")->assertNotFound();
    }

    public function test_artist_refers_someone_who_accepts_from_the_email_link(): void
    {
        $artist = $this->makeUser('artist');
        $this->actingAs($artist, 'artists')->postJson('/spa-api/referrals', ['firstName' => 'Rae', 'email' => 'bad', 'instagram' => 'rae.ink'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Enter a valid email address');

        $id = $this->postJson('/spa-api/referrals', ['firstName' => 'Rae', 'email' => 'rae@ink.test', 'instagram' => 'rae.ink'])->assertOk()->json('id');
        $referral = Referral::findOrFail($id);
        $this->assertSame('Pending', $referral->status);

        $token = rawurlencode(app(ReferralToken::class)->for($id));
        auth('artists')->logout();
        $this->getJson("/spa-api/public/referrals/{$token}")->assertOk()->assertJsonPath('state', 'pending')->assertJsonPath('referrer.name', $artist->name);
        $this->postJson("/spa-api/public/referrals/{$token}/confirm")->assertOk();
        $this->assertSame('Confirmed', $referral->fresh()->status);
        $this->getJson("/spa-api/public/referrals/{$token}")->assertJsonPath('state', 'confirmed');
        $this->getJson('/spa-api/public/referrals/not-a-token')->assertNotFound();
    }

    public function test_reject_link_and_expired_referrals(): void
    {
        $artist = $this->makeUser('artist');
        $open = $this->referral($artist, now()->addDays(3));
        $lapsed = $this->referral($artist, now()->subDay());
        $tokens = app(ReferralToken::class);

        $this->postJson('/spa-api/public/referrals/'.rawurlencode($tokens->for($open->id)).'/reject')->assertOk();
        $this->assertSame('Reject', $open->fresh()->status);

        // Still "Pending" in the table, but past expires_at: the link reads as expired and can't be answered.
        $lapsedToken = rawurlencode($tokens->for($lapsed->id));
        $this->getJson("/spa-api/public/referrals/{$lapsedToken}")->assertOk()->assertJsonPath('state', 'expired');
        $this->postJson("/spa-api/public/referrals/{$lapsedToken}/confirm")->assertStatus(409);
        $this->assertSame('Pending', $lapsed->fresh()->status);
    }

    public function test_referrals_are_scoped_to_the_artist_and_admin_sees_all(): void
    {
        $referral = $this->referral($this->makeUser('artist'), now()->addDays(3));

        $this->actingAs($this->makeUser('artist'), 'artists')->putJson("/spa-api/referrals/{$referral->id}", ['firstName' => 'X', 'email' => 'x@ink.test', 'instagram' => 'x'])->assertNotFound();
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/admin/referrals')->assertOk()->assertJsonPath('data.0.id', $referral->id);
    }

    private function referral(User $artist, \DateTimeInterface $expiresAt): Referral
    {
        $referral = new Referral;
        $referral->forceFill([
            'artist_id' => $artist->id, 'referred_firstname' => 'Sam', 'referred_email' => fake()->unique()->safeEmail(),
            'referred_phone' => '', 'referred_instagram_id' => 'sam', 'status' => 'Pending', 'email_count' => 1, 'credit' => 0,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ])->save();

        return $referral;
    }
}
