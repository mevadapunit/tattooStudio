<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Dashboard;

use App\Http\Controllers\artist\StudioAdminAuthController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/spa-api/dashboard/calendar?from=2026-12-01&to=2026-12-31')->assertStatus(401);
    }

    public function test_admin_gets_platform_kpis_trends_and_newest_artists(): void
    {
        $this->makeUser('artist', ['name' => 'Newest Artist']);

        $res = $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/dashboard')->assertOk();

        $res->assertJsonPath('role', 'ADMIN')
            ->assertJsonPath('kpis.0.key', 'artists')
            ->assertJsonPath('kpis.0.value', 1)
            ->assertJsonCount(6, 'trend.growth')
            ->assertJsonPath('recentArtists.0.name', 'Newest Artist');
    }

    public function test_an_artist_sees_their_own_numbers_and_next_appointments(): void
    {
        $me = $this->makeUser('artist');
        $customer = $this->makeUser('customer', ['name' => 'Cara Client']);
        $this->makeAppointment($me, $customer);
        $this->makeAppointment($this->makeUser('artist'), $customer);

        $res = $this->actingAs($me, 'artists')->getJson('/spa-api/dashboard')->assertOk();

        $kpis = collect($res->json('kpis'))->keyBy('key');
        $this->assertSame(1, $kpis['upcoming']['value']);
        $this->assertSame('money', $kpis['revenue']['format']);
        $res->assertJsonCount(1, 'nextAppointments')->assertJsonPath('nextAppointments.0.customer.name', 'Cara Client');
    }

    public function test_the_front_desk_sees_no_money(): void
    {
        $artist = $this->makeUser('artist');

        $res = $this->actingAs($artist, 'artists')
            ->withSession([StudioAdminAuthController::SESSION_KEY => ['artist_id' => $artist->id]])
            ->getJson('/spa-api/dashboard')->assertOk();

        $keys = collect($res->json('kpis'))->pluck('key');
        $this->assertNotContains('revenue', $keys);
        $this->assertNull($res->json('subscription'));
        $this->assertArrayNotHasKey('revenue', $res->json('trend'));
    }

    public function test_the_calendar_is_scoped_to_the_artist_and_validates_the_range(): void
    {
        $me = $this->makeUser('artist');
        $customer = $this->makeUser('customer');
        $mine = $this->makeAppointment($me, $customer, ['start_datetime' => '2026-12-10 10:00:00']);
        $this->makeAppointment($this->makeUser('artist'), $customer, ['start_datetime' => '2026-12-11 10:00:00']);

        $this->actingAs($me, 'artists')->getJson('/spa-api/dashboard/calendar?from=2026-11-29&to=2027-01-02')
            ->assertOk()
            ->assertJsonCount(1, 'appointments')
            ->assertJsonPath('appointments.0.id', $mine)
            ->assertJsonPath('appointments.0.localStart', '2026-12-10T10:00');

        $this->actingAs($me, 'artists')->getJson('/spa-api/dashboard/calendar?from=2026-01-01&to=2026-12-31')->assertStatus(422);
    }

    public function test_plan_cards_are_for_admin_and_sales_only(): void
    {
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/dashboard/plans')
            ->assertOk()->assertJsonStructure(['plans', 'totals' => ['artists', 'onPlan', 'noPlan', 'revenue', 'paidArtists'], 'range']);
    }

    public function test_customers_cannot_open_plan_cards(): void
    {
        $this->actingAs($this->makeUser('customer'), 'customers')->getJson('/spa-api/dashboard/plans')->assertStatus(403);
    }

    public function test_a_customer_gets_their_extras(): void
    {
        $me = $this->makeUser('customer');
        $this->makeAppointment($this->makeUser('artist'), $me);

        $this->actingAs($me, 'customers')->getJson('/spa-api/dashboard')
            ->assertOk()
            ->assertJsonPath('role', 'CUSTOMER')
            ->assertJsonPath('kpis.2.key', 'upcoming')
            ->assertJsonPath('extras.stats.upcoming', 1)
            ->assertJsonPath('extras.stats.confirmed', 1);
    }
}
