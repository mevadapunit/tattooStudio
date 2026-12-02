<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\People;

use App\Domain\People\Mail\PeopleMail;
use App\Models\ArtistAccountRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Admin › Artists / Sales team / Artist requests, Sales › My artists, "Sign in as" + "Back". */
final class ArtistsAdminTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        Mail::fake();
    }

    public function test_only_admin_and_sales_list_artists_and_sales_see_only_their_own(): void
    {
        $sales = $this->makeUser('sales');
        $mine = $this->makeUser('artist', ['created_by' => $sales->id]);
        $other = $this->makeUser('artist');

        $this->getJson('/spa-api/artists')->assertUnauthorized();
        $this->actingAs($this->makeUser('artist'), 'artists')->getJson('/spa-api/artists')->assertForbidden();

        $ids = collect($this->actingAs($sales, 'sales')->getJson('/spa-api/artists')->assertOk()->json('data'))->pluck('id');
        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($other->id, $ids);

        $this->getJson("/spa-api/artists/{$mine->id}")->assertOk();
        $this->getJson("/spa-api/artists/{$other->id}")->assertNotFound();
        $this->postJson("/spa-api/artists/{$other->id}/hold")->assertNotFound();
    }

    public function test_admin_holds_releases_and_deletes_an_artist(): void
    {
        $artist = $this->makeUser('artist');
        $this->actingAs($this->makeUser('admin'), 'admins');

        $this->postJson("/spa-api/artists/{$artist->id}/hold")->assertOk()->assertJsonPath('accountHold', true);
        $this->assertSame(1, (int) $artist->fresh()->account_hold);
        $this->postJson("/spa-api/artists/{$artist->id}/hold")->assertOk()->assertJsonPath('accountHold', false);

        $this->deleteJson("/spa-api/artists/{$artist->id}")->assertOk();
        $this->getJson("/spa-api/artists/{$artist->id}")->assertNotFound();
    }

    public function test_admin_signs_in_as_an_artist_and_comes_back(): void
    {
        $admin = $this->makeUser('admin');
        $artist = $this->makeUser('artist');

        $this->actingAs($admin, 'admins')->postJson("/spa-api/artists/{$artist->id}/impersonate")
            ->assertOk()->assertJsonPath('redirect', '/studio');
        $this->assertAuthenticatedAs($artist, 'artists');
        $this->getJson('/spa-api/me')->assertOk()->assertJsonPath('user.impersonated', true);

        $this->get('/spa-api/people/revert')->assertRedirect("/admin/artists/{$artist->id}");
        $this->assertAuthenticatedAs($admin, 'admins');
        $this->assertGuest('artists');
        $this->assertDatabaseHas('people_activity_logs', ['entity_id' => $artist->id, 'action' => 'impersonation.start']);
    }

    public function test_admin_signs_in_as_a_sales_user_and_comes_back(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales');

        $this->actingAs($admin, 'admins')->postJson("/spa-api/sales/{$sales->id}/impersonate")->assertOk();
        $this->assertAuthenticatedAs($sales, 'sales');

        $this->postJson('/spa-api/people/revert')->assertOk()->assertJsonPath('redirect', "/admin/sales/{$sales->id}");
        $this->assertAuthenticatedAs($admin, 'admins');
    }

    public function test_sales_signs_in_only_as_their_own_artists(): void
    {
        $sales = $this->makeUser('sales');
        $mine = $this->makeUser('artist', ['created_by' => $sales->id]);
        $other = $this->makeUser('artist');

        $this->actingAs($sales, 'sales')->postJson("/spa-api/artists/{$other->id}/impersonate")->assertNotFound();
        $this->postJson("/spa-api/artists/{$mine->id}/impersonate")->assertOk();
        $this->assertAuthenticatedAs($mine, 'artists');

        $this->postJson('/spa-api/people/revert')->assertOk()->assertJsonPath('redirect', "/studio/artists/{$mine->id}");
        $this->assertAuthenticatedAs($sales, 'sales');
    }

    public function test_revert_without_impersonation_is_refused(): void
    {
        $this->actingAs($this->makeUser('admin'), 'admins')->postJson('/spa-api/people/revert')->assertStatus(400);
    }

    public function test_sales_team_and_requests_are_admin_only(): void
    {
        $sales = $this->makeUser('sales');
        $this->actingAs($sales, 'sales')->getJson('/spa-api/sales')->assertForbidden();
        $this->actingAs($sales, 'sales')->getJson('/spa-api/artist-requests')->assertForbidden();
        $this->actingAs($sales, 'sales')->getJson('/spa-api/artist-report')->assertForbidden();

        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/sales')->assertOk();
    }

    public function test_admin_approves_an_artist_request_and_the_applicant_is_emailed(): void
    {
        $request = ArtistAccountRequest::create([
            'first_name' => 'Rae', 'last_name' => 'Ink', 'username' => 'rae.ink', 'email' => 'rae@ink.test',
            'phone' => '5551234567', 'instagram' => '', 'shop_address' => '1 Main St',
        ]);

        $this->actingAs($this->makeUser('admin'), 'admins')->postJson("/spa-api/artist-requests/{$request->id}/approve")
            ->assertOk()->assertJsonPath('createUrl', "/admin/artists/new?request={$request->id}");

        Mail::assertSent(PeopleMail::class, fn (PeopleMail $m): bool => $m->hasTo('rae@ink.test') && $m->template === 'people.artist_request_approved');
        $this->assertFalse(User::where('email', 'rae@ink.test')->exists());
    }
}
