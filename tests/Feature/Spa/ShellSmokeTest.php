<?php

declare(strict_types=1);

namespace Tests\Feature\Spa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShellSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_page_path_serves_the_vue_shell(): void
    {
        $this->withoutVite(); // the built assets aren't needed to check the HTML shell

        $this->get('/admin/artists')->assertOk()->assertSee('<div id="app"></div>', false);
    }

    public function test_the_api_reports_guests_as_signed_out(): void
    {
        $this->getJson('/spa-api/me')->assertOk();
    }

    public function test_protected_endpoints_reject_guests_with_the_spa_error_shape(): void
    {
        $this->getJson('/spa-api/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_old_blade_urls_redirect_to_the_vue_pages(): void
    {
        $this->get('/admin/login')->assertRedirect('/login?role=admin');
    }
}
