<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Site;

use App\Models\Spa\Site\SitePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Header & footer, reusable sections, the media library and the public reads. */
final class SiteChromeAndMediaTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    public function test_header_and_footer_are_validated_saved_and_reset(): void
    {
        $admin = $this->makeUser('admin');
        $this->getJson('/spa-api/site/chrome')->assertOk()->assertExactJson(['chrome' => null, 'footerBlocks' => null]);

        $this->actingAs($admin, 'admins')->putJson('/spa-api/site/admin/chrome', ['chrome' => ['header' => ['menu' => [['id' => 'a', 'label' => '', 'href' => 'javascript:x']]], 'topBar' => [], 'footer' => []]])
            ->assertStatus(422)->assertJsonValidationErrors(['chrome.header.menu.0.label', 'chrome.header.menu.0.href']);

        $saved = $this->actingAs($admin, 'admins')->putJson('/spa-api/site/admin/chrome', [
            'chrome' => ['header' => ['logoText' => 'Ink Co', 'menu' => [['id' => 'a', 'label' => 'Home', 'href' => '/']]], 'topBar' => [], 'footer' => ['mode' => 'standard'], 'theme' => ['design' => 'classic']],
            'baseUpdatedAt' => null,
        ])->assertOk()->json();
        $this->getJson('/spa-api/site/chrome')->assertJsonPath('chrome.header.logoText', 'Ink Co')->assertJsonPath('chrome.theme.design', 'classic')->assertJsonPath('chrome.header.fontSize', 16);

        // A stale editor can't overwrite a newer save.
        $this->actingAs($admin, 'admins')->putJson('/spa-api/site/admin/chrome', ['chrome' => ['header' => [], 'topBar' => [], 'footer' => []], 'baseUpdatedAt' => '2000-01-01T00:00:00.000Z'])->assertStatus(409);
        $this->actingAs($admin, 'admins')->putJson('/spa-api/site/admin/chrome', ['chrome' => ['header' => [], 'topBar' => [], 'footer' => []], 'baseUpdatedAt' => $saved['updatedAt']])->assertOk();

        $this->actingAs($admin, 'admins')->deleteJson('/spa-api/site/admin/chrome')->assertOk();
        $this->getJson('/spa-api/site/chrome')->assertJsonPath('chrome', null);
    }

    public function test_the_footer_design_page_is_made_once(): void
    {
        $admin = $this->makeUser('admin');
        $id = $this->actingAs($admin, 'admins')->postJson('/spa-api/site/admin/chrome/footer-page', ['blocks' => [['t' => 'rich', 'html' => '<p>Foot<script>x</script></p>']]])->assertOk()->json('id');
        $this->actingAs($admin, 'admins')->postJson('/spa-api/site/admin/chrome/footer-page', ['blocks' => []])->assertOk()->assertJsonPath('id', $id);
        $part = SitePage::query()->findOrFail($id);
        $this->assertSame('PART', $part->kind);
        $this->assertSame('<p>Foot</p>', $part->blocks[0]['html']);
        $this->getJson('/spa-api/site/chrome')->assertJsonPath('footerBlocks.0.html', '<p>Foot</p>');
        $this->getJson('/spa-api/site/pages/by-path?path=site-footer')->assertStatus(404);
    }

    public function test_reusable_sections_are_saved_sanitized_and_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $t = $this->actingAs($admin, 'admins')->postJson('/spa-api/site/admin/templates', ['name' => ' <b>Hero</b> ', 'block' => ['t' => 'section', 'c' => [['t' => 'rich', 'html' => '<p>x<script>1</script></p>']]]])
            ->assertOk()->assertJsonPath('template.name', 'Hero')->assertJsonPath('template.block.c.0.html', '<p>x</p>')->json('template');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/templates')->assertJsonCount(1);
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/site/admin/templates/{$t['id']}")->assertOk();
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/templates')->assertJsonCount(0);
        $this->actingAs($admin, 'admins')->postJson('/spa-api/site/admin/templates', ['name' => '', 'block' => ['t' => 'section']])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_media_uploads_accept_pictures_only_and_are_listed(): void
    {
        $admin = $this->makeUser('admin');
        $res = $this->actingAs($admin, 'admins')->post('/spa-api/site/admin/media', ['file' => UploadedFile::fake()->image('wide.jpg', 3000, 1000)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('kind', 'image')->assertJsonPath('width', 2400)->json();
        $this->assertFileExists(public_path(ltrim($res['url'], '/')));
        $this->actingAs($admin, 'admins')->post('/spa-api/site/admin/media', ['file' => UploadedFile::fake()->create('x.php', 1, 'text/x-php')], ['Accept' => 'application/json'])->assertStatus(400);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/site/admin/media?kind=image')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'wide.jpg');
        File::delete(public_path(ltrim($res['url'], '/')));
    }

    public function test_the_public_page_read_hides_unpublished_pages(): void
    {
        SitePage::factory()->create(['path' => 'live', 'seo_title' => 'Live page']);
        SitePage::factory()->hidden()->create(['path' => 'draft']);
        $this->getJson('/spa-api/site/pages/by-path?path=/live/')->assertOk()->assertJsonPath('seoTitle', 'Live page')->assertJsonPath('fields', null);
        $this->getJson('/spa-api/site/pages/by-path?path=draft')->assertStatus(404);
        $this->getJson('/spa-api/site/pages/paths')->assertOk()->assertJsonCount(1);
    }
}
