<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Search;

use App\Http\Controllers\artist\StudioAdminAuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** GET /spa-api/search on the database fallback (no Meilisearch in tests). */
final class GlobalSearchTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
    }

    private function user(string $type, array $attrs = []): User
    {
        return $this->makeUser($type, $attrs);
    }

    private function appointment(User $artist, User $customer, string $design): int
    {
        return (int) DB::table('appointments')->insertGetId([
            'artist_id' => $artist->id,
            'user_id' => $customer->id,
            'design_name' => $design,
            'appointment_identifier' => strtoupper(fake()->bothify('??##??##')),
            'start_datetime' => now()->addDays(3),
            'end_datetime' => now()->addDays(3)->addHours(2),
            'appointment_status' => 'CONFIRMED',
            'isarchive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function quote(User $artist, User $customer, string $design): int
    {
        return (int) DB::table('quotes')->insertGetId([
            'artist_id' => $artist->id,
            'user_id' => $customer->id,
            'design_name' => $design,
            'status' => 'Requested',
            'quote_type' => 0,
            'isarchive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guests_are_rejected(): void
    {
        $this->getJson('/spa-api/search?q=rose')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_the_query_is_required(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/search')->assertStatus(422)->assertJsonValidationErrors('q');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/search?q=x&scope=nope')->assertStatus(422);
    }

    public function test_admin_finds_artists_and_bookings_with_panel_links(): void
    {
        $artist = $this->user('artist', ['name' => 'Rosa Blackwork']);
        $customer = $this->user('customer', ['name' => 'Carl Client']);
        $id = $this->appointment($artist, $customer, 'Rose sleeve');

        $res = $this->actingAs($this->user('admin'), 'admins')->getJson('/spa-api/search?q=ros')->assertOk();

        $groups = collect($res->json('groups'))->keyBy('type');
        $this->assertSame("/admin/artists/{$artist->id}", $groups['artists']['items'][0]['href']);
        $this->assertSame("/admin/appointments/{$id}", $groups['appointments']['items'][0]['href']);
    }

    public function test_an_artist_only_finds_their_own_records(): void
    {
        $me = $this->user('artist');
        $other = $this->user('artist');
        $customer = $this->user('customer');
        $mine = $this->appointment($me, $customer, 'Dragon back piece');
        $this->appointment($other, $customer, 'Dragon forearm');

        $res = $this->actingAs($me, 'artists')->getJson('/spa-api/search?q=dragon&scope=appointments')->assertOk();

        $this->assertSame([$mine], collect($res->json('groups.0.items'))->pluck('id')->all());
        $this->assertStringStartsWith('/studio/appointments/', $res->json('groups.0.items.0.href'));
    }

    public function test_an_appointment_is_found_by_its_id(): void
    {
        $me = $this->user('artist');
        $id = $this->appointment($me, $this->user('customer'), 'Koi');

        $res = $this->actingAs($me, 'artists')->getJson("/spa-api/search?q=%23{$id}&scope=appointments")->assertOk();

        $this->assertSame('Appointment ID', $res->json('groups.0.items.0.matched'));
    }

    public function test_a_customer_only_sees_their_own_quotes_and_appointments(): void
    {
        $artist = $this->user('artist');
        $me = $this->user('customer');
        $someone = $this->user('customer');
        $this->quote($artist, $me, 'Lotus');
        $this->quote($artist, $someone, 'Lotus too');

        $res = $this->actingAs($me, 'customers')->getJson('/spa-api/search?q=lotus')->assertOk();

        $this->assertSame(['quotes'], collect($res->json('groups'))->pluck('type')->all());
        $this->assertCount(1, $res->json('groups.0.items'));
        $this->assertStringStartsWith('/account/quotes/', $res->json('groups.0.items.0.href'));
    }

    public function test_the_front_desk_gets_walk_ins_and_appointments_only(): void
    {
        $artist = $this->user('artist');
        $customer = $this->user('customer', ['name' => 'Wanda Walkin', 'created_by' => $artist->id, 'walkin' => 1]);
        $this->appointment($artist, $customer, 'Wave');
        $this->quote($artist, $customer, 'Wave quote');

        $res = $this->actingAs($artist, 'artists')
            ->withSession([StudioAdminAuthController::SESSION_KEY => ['artist_id' => $artist->id]])
            ->getJson('/spa-api/search?q=wa')->assertOk();

        $groups = collect($res->json('groups'))->keyBy('type');
        $this->assertEqualsCanonicalizing(['customers', 'appointments'], $groups->keys()->all());
        $this->assertSame('Walk-ins & customers', $groups['customers']['label']);
        $this->assertStringStartsWith('/studio/walk-ins?q=', $groups['customers']['items'][0]['href']);
    }
}
