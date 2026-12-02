<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\PublicSite;

use App\Domain\PublicSite\Mail\AdvertiseDecisionMail;
use App\Models\AdvertiseHere;
use App\Models\ContactUs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Admin › Contact and Admin › Advertise: admins only; list, counts, decisions, deletes. */
final class InboxTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private function ad(array $over = []): AdvertiseHere
    {
        return AdvertiseHere::query()->create($over + ['contact_person' => 'Bo', 'email' => 'bo@example.com', 'description' => 'Ad', 'image' => 'advertise_images/x.png', 'link' => 'https://x.example', 'status' => 'Pending']);
    }

    public function test_only_admins_reach_the_inboxes(): void
    {
        $this->getJson('/spa-api/admin/contact')->assertStatus(401);
        $this->actingAs($this->makeUser('artist'), 'artists')->getJson('/spa-api/admin/advertise')->assertStatus(403);
        $this->actingAs($this->makeUser('customer'), 'customers')->getJson('/spa-api/admin/contact')->assertStatus(403);
    }

    public function test_contact_list_filters_counts_and_deletes(): void
    {
        ContactUs::query()->create(['vFullName' => 'Ann', 'vEmail' => 'ann@example.com', 'vPhone' => '5625551234', 'tMessage' => 'Hi', 'eUserType' => 'artist']);
        $other = ContactUs::query()->create(['vFullName' => 'Bob', 'vEmail' => 'bob@example.com', 'vPhone' => '', 'tMessage' => 'Yo', 'eUserType' => 'customer']);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/contact?userType=ARTIST')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.fullName', 'Ann')->assertJsonPath('data.0.userType', 'ARTIST');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/contact?q=555')->assertJsonPath('meta.total', 1);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/contact/counts')->assertExactJson(['all' => 2, 'CUSTOMER' => 1, 'ARTIST' => 1]);
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/admin/contact/{$other->iContactUsId}")->assertOk()->assertJsonPath('message', 'Message deleted.');
        $this->actingAs($admin, 'admins')->postJson('/spa-api/admin/contact/bulk-delete', ['ids' => [999]])->assertOk()->assertJsonPath('deleted', 0);
        $this->assertSame(1, ContactUs::query()->count());
    }

    public function test_advertise_decisions_email_the_submitter(): void
    {
        Mail::fake();
        $ad = $this->ad();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/advertise/counts')->assertExactJson(['all' => 1, 'PENDING' => 1, 'APPROVED' => 0, 'REJECTED' => 0]);
        $this->actingAs($admin, 'admins')->postJson("/spa-api/admin/advertise/{$ad->id}/approve")->assertOk()->assertJsonPath('status', 'APPROVED')->assertJsonPath('mailed', true);
        $this->assertSame('Approved', $ad->fresh()->status);
        Mail::assertSent(AdvertiseDecisionMail::class, fn ($m) => $m->hasTo('bo@example.com') && $m->approved);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/advertise?status=APPROVED')->assertJsonPath('meta.total', 1);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/admin/advertise/999999')->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/admin/advertise/{$ad->id}")->assertOk();
        $this->assertNull($ad->fresh());
    }
}
