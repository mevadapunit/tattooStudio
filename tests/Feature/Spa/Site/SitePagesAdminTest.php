<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Site;

use App\Models\Spa\Site\SitePage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Admin › Site pages: access, list, save (sanitized, revisions, redirects), status, delete. */
final class SitePagesAdminTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->makeUser('admin');
    }

    public function test_guests_and_other_roles_are_rejected(): void
    {
        $this->getJson('/spa-api/site/admin/pages')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $customer = $this->makeUser('customer');
        $this->actingAs($customer, 'customers')->getJson('/spa-api/site/admin/pages')->assertStatus(403);
        $artist = $this->makeUser('artist');
        $page = SitePage::factory()->create();
        $this->actingAs($artist, 'artists')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'Hacked'])->assertStatus(403);
        $this->assertSame($page->title, $page->fresh()->title);
    }

    public function test_admin_lists_pages_with_filters_and_counts(): void
    {
        SitePage::factory()->create(['path' => 'alpha', 'title' => 'Alpha']);
        SitePage::factory()->hidden()->create(['path' => 'beta', 'title' => 'Beta']);
        SitePage::factory()->app()->create(['path' => 'contact-us', 'title' => 'Contact Us']);
        SitePage::factory()->create(['kind' => 'PART', 'path' => 'site-footer', 'title' => 'Footer design']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/pages')
            ->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.path', 'alpha')->assertJsonStructure(['data' => [['id', 'kind', 'path', 'title', 'status', 'blockCount', 'updatedAt']], 'meta']);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/pages?status=HIDDEN')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.path', 'beta');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/pages?kind=APP')->assertJsonPath('data.0.path', 'contact-us');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/pages?q=alp')->assertJsonPath('meta.total', 1);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/pages/counts')->assertExactJson(['all' => 3, 'CONTENT' => 2, 'APP' => 1, 'PUBLISHED' => 2, 'HIDDEN' => 1]);
    }

    public function test_saving_sanitizes_html_and_keeps_a_revision(): void
    {
        $page = SitePage::factory()->create(['path' => 'about']);
        $admin = $this->admin();
        $show = $this->actingAs($admin, 'admins')->getJson("/spa-api/site/admin/pages/{$page->id}")->assertOk()->json();

        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", [
            'title' => 'About us',
            'hero' => ['title' => 'About', 'intro' => '<p onclick="x()">Hi<script>alert(1)</script> <a href="javascript:alert(1)">x</a></p>'],
            'blocks' => [['t' => 'rich', 'html' => '<p style="color: red; background: url(x)">ok</p><iframe src="https://evil.example/x"></iframe>'], ['t' => 'code', 'text' => '<b>kept as text</b>']],
            'baseUpdatedAt' => $show['updatedAt'],
        ])->assertOk()->assertJsonPath('page.path', 'about');

        $fresh = $page->fresh();
        $this->assertSame('About us', $fresh->title);
        $this->assertSame('<p>Hi <a>x</a></p>', $fresh->hero['intro']);
        $this->assertSame('<p style="color: red;">ok</p>', $fresh->blocks[0]['html']);
        $this->assertSame('<b>kept as text</b>', $fresh->blocks[1]['text']);
        $this->assertSame(1, $fresh->revisions()->count());

        // The version the editor loaded is gone: a second save with it is refused.
        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'Again', 'baseUpdatedAt' => $show['updatedAt']])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
    }

    public function test_changing_the_address_leaves_a_redirect_and_reserved_addresses_are_refused(): void
    {
        $page = SitePage::factory()->create(['path' => 'old-name']);
        $other = SitePage::factory()->create(['path' => 'taken']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'X', 'path' => 'admin'])
            ->assertStatus(422)->assertJsonValidationErrors('path');
        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'X', 'path' => 'taken'])
            ->assertStatus(409);
        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'X', 'path' => '/new-name/'])
            ->assertOk()->assertJsonPath('page.oldPath', 'old-name')->assertJsonPath('page.path', 'new-name');

        $this->getJson('/spa-api/site/pages/by-path?path=old-name')->assertOk()->assertExactJson(['redirect' => '/new-name']);
        $this->getJson('/spa-api/site/pages/by-path?path=new-name')->assertOk()->assertJsonPath('kind', 'CONTENT');

        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/site/admin/pages/{$page->id}/redirects", ['fromPath' => '/old-name'])->assertOk();
        $this->getJson('/spa-api/site/pages/by-path?path=old-name')->assertStatus(404);
        $this->assertNotNull($other->fresh());
    }

    public function test_hidden_pages_are_not_served_and_app_pages_cannot_be_hidden_or_deleted(): void
    {
        $page = SitePage::factory()->create(['path' => 'temp']);
        $app = SitePage::factory()->app()->create(['path' => 'contact-us']);
        $admin = $this->admin();

        $this->actingAs($admin, 'admins')->postJson("/spa-api/site/admin/pages/{$page->id}/status", ['status' => 'HIDDEN'])->assertOk();
        $this->getJson('/spa-api/site/pages/by-path?path=temp')->assertStatus(404);
        $this->actingAs($admin, 'admins')->postJson("/spa-api/site/admin/pages/{$app->id}/status", ['status' => 'HIDDEN'])->assertStatus(400);
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/site/admin/pages/{$app->id}")->assertStatus(400);
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/site/admin/pages/{$page->id}")->assertOk();
        $this->assertNull($page->fresh());
    }

    public function test_admin_creates_a_hidden_page_copied_from_another(): void
    {
        $source = SitePage::factory()->create(['path' => 'source']);
        $res = $this->actingAs($this->admin(), 'admins')->postJson('/spa-api/site/admin/pages', ['title' => 'Copy', 'path' => 'copy-page', 'copyFromId' => $source->id])->assertOk();
        $copy = SitePage::query()->findOrFail($res->json('id'));
        $this->assertSame('HIDDEN', $copy->status);
        $this->assertEquals($source->fresh()->blocks, $copy->blocks);
        $this->actingAs($this->admin(), 'admins')->postJson('/spa-api/site/admin/pages', ['title' => '', 'path' => 'Bad Path!'])->assertStatus(422)->assertJsonValidationErrors(['title', 'path']);
    }

    public function test_revisions_can_be_listed_and_loaded(): void
    {
        $page = SitePage::factory()->create(['path' => 'rev', 'title' => 'First']);
        $admin = $this->admin();
        $this->actingAs($admin, 'admins')->putJson("/spa-api/site/admin/pages/{$page->id}", ['title' => 'Second'])->assertOk();
        $list = $this->actingAs($admin, 'admins')->getJson("/spa-api/site/admin/pages/{$page->id}/revisions")->assertOk()->assertJsonCount(1)->json();
        $this->assertSame('First', $list[0]['title']);
        $this->actingAs($admin, 'admins')->getJson("/spa-api/site/admin/pages/{$page->id}/revisions/{$list[0]['id']}")->assertOk()->assertJsonPath('data.title', 'First');
    }
}
