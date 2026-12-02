<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Bookings;

use App\Domain\Bookings\Services\ConsentLinks;
use App\Http\Controllers\artist\StudioAdminAuthController;
use App\Models\Spa\Reviews\CustomerReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

final class ReviewsAndConsentTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        Mail::fake();
    }

    /** A finished session (yesterday, confirmed) for the artist. */
    private function pastAppointment(User $artist, User $customer): int
    {
        return $this->makeAppointment($artist, $customer, [
            'start_datetime' => now('America/Los_Angeles')->subDay(),
            'end_datetime' => now('America/Los_Angeles')->subDay()->addHours(2),
        ]);
    }

    private function review(User $artist, array $attrs = []): CustomerReview
    {
        return CustomerReview::create($attrs + [
            'artist_id' => $artist->id,
            'customer_name' => 'Cara Client',
            'email' => 'cara@example.com',
            'token_hash' => CustomerReview::hashToken('tok_'.str_repeat('a', 30)),
            'requested_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function test_tattoo_done_asks_the_customer_for_a_review_once(): void
    {
        $artist = $this->makeUser('artist');
        $id = $this->pastAppointment($artist, $this->makeUser('customer', ['name' => 'Cara Client']));

        $this->actingAs($artist, 'artists')->postJson("/spa-api/appointments/{$id}/done", ['done' => true])
            ->assertOk()->assertJsonPath('message', 'Marked as done. Cara Client was emailed a link to review the tattoo.');
        $this->actingAs($artist, 'artists')->postJson("/spa-api/appointments/{$id}/done", ['done' => false])->assertOk();
        $this->actingAs($artist, 'artists')->postJson("/spa-api/appointments/{$id}/done", ['done' => true])
            ->assertOk()->assertJsonPath('message', 'Marked as done.');

        $this->assertSame(1, CustomerReview::where('appointment_id', $id)->count());
    }

    public function test_a_future_session_cannot_be_marked_done(): void
    {
        $artist = $this->makeUser('artist');
        $id = $this->makeAppointment($artist, $this->makeUser('customer'));

        $this->actingAs($artist, 'artists')->postJson("/spa-api/appointments/{$id}/done")->assertStatus(409);
    }

    public function test_another_artists_appointment_is_a_404(): void
    {
        $id = $this->pastAppointment($this->makeUser('artist'), $this->makeUser('customer'));

        $this->actingAs($this->makeUser('artist'), 'artists')->postJson("/spa-api/appointments/{$id}/done")->assertStatus(404);
        $this->actingAs($this->makeUser('artist'), 'artists')->getJson("/spa-api/reviews/appointment/{$id}")->assertStatus(404);
    }

    public function test_artists_see_only_their_own_reviews_and_admins_see_all(): void
    {
        $me = $this->makeUser('artist');
        $this->review($me);
        $this->review($this->makeUser('artist'), ['token_hash' => null, 'skip_reason' => 'no_email', 'email' => null]);

        $this->actingAs($me, 'artists')->getJson('/spa-api/reviews')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.status', 'waiting');
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/reviews/summary')
            ->assertOk()->assertJsonPath('counts.all', 2)->assertJsonPath('counts.no_email', 1)->assertJsonPath('emailed', 1);
    }

    public function test_sales_and_the_front_desk_cannot_read_reviews(): void
    {
        $artist = $this->makeUser('artist');
        $this->actingAs($this->makeUser('sales'), 'sales')->getJson('/spa-api/reviews')->assertStatus(403);
        $this->actingAs($artist, 'artists')->withSession([StudioAdminAuthController::SESSION_KEY => ['artist_id' => $artist->id]])
            ->getJson('/spa-api/reviews')->assertStatus(403);
    }

    public function test_only_admins_resend_review_links(): void
    {
        $artist = $this->makeUser('artist');
        $review = $this->review($artist);

        $this->actingAs($artist, 'artists')->postJson("/spa-api/reviews/{$review->id}/resend")->assertStatus(403);
        $this->actingAs($this->makeUser('admin'), 'admins')->postJson("/spa-api/reviews/{$review->id}/resend")->assertOk();
        $this->assertNotNull($review->fresh()->reminded_at);
    }

    public function test_the_public_review_page_takes_one_review(): void
    {
        $artist = $this->makeUser('artist');
        $this->review($artist);
        $token = 'tok_'.str_repeat('a', 30);

        $this->getJson("/spa-api/public/reviews/{$token}")->assertOk()->assertJsonPath('state', 'open')->assertJsonMissingPath('email');
        $this->postJson("/spa-api/public/reviews/{$token}", ['rating' => 0])->assertStatus(422)->assertJsonValidationErrors('rating');
        $this->postJson("/spa-api/public/reviews/{$token}", ['rating' => 5, 'comment' => 'Great'])->assertOk();
        $this->postJson("/spa-api/public/reviews/{$token}", ['rating' => 1])->assertStatus(409);
        $this->getJson("/spa-api/public/reviews/{$token}")->assertJsonPath('state', 'submitted')->assertJsonPath('review.rating', 5);
        $this->getJson('/spa-api/public/reviews/'.str_repeat('b', 34))->assertJsonPath('state', 'invalid');
    }

    public function test_consent_links_are_signed_and_old_links_are_expired(): void
    {
        $artist = $this->makeUser('artist');
        $customer = $this->makeUser('customer');
        $quoteId = (int) DB::table('quotes')->insertGetId(['artist_id' => $artist->id, 'user_id' => $customer->id, 'quote_type' => 1, 'link_send_status' => '1', 'created_at' => now(), 'updated_at' => now()]);
        $links = app(ConsentLinks::class);

        $this->getJson('/spa-api/consent-form/'.$links->token($quoteId))->assertOk()->assertJsonPath('state', 'ok');
        $this->getJson('/spa-api/consent-form/'.$links->token($quoteId).'x')->assertJsonPath('code', 'invalid');
        $this->getJson("/spa-api/consent-form/{$customer->id}/{$artist->id}/{$quoteId}")->assertJsonPath('code', 'expired');

        $this->travel(31)->days();
        $this->getJson('/spa-api/consent-form/'.$links->token($quoteId, 30))->assertJsonPath('state', 'ok');
        $this->travelBack();
        $expired = $links->token($quoteId, 30);
        $this->travel(31)->days();
        $this->getJson('/spa-api/consent-form/'.$expired)->assertJsonPath('code', 'expired');
    }

    public function test_the_front_desk_can_send_the_consent_form_for_an_appointment(): void
    {
        $artist = $this->makeUser('artist');
        $id = $this->makeAppointment($artist, $this->makeUser('customer', ['email' => 'cara@example.com']));

        $this->actingAs($artist, 'artists')->withSession([StudioAdminAuthController::SESSION_KEY => ['artist_id' => $artist->id]])
            ->postJson("/spa-api/appointments/{$id}/consent")->assertOk()->assertJsonPath('message', 'Consent form sent to cara@example.com.');
        $this->assertNotNull(DB::table('appointments')->where('id', $id)->value('quote_id'));
    }
}
