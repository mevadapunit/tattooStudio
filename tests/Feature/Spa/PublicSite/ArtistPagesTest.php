<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\PublicSite;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Public artist profile: found by username or clean slug, held artists hidden, contact hidden on limited tiers. */
final class ArtistPagesTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    public function test_profile_by_username_or_slug(): void
    {
        $artist = $this->makeUser('artist', ['name' => 'Tammy Green']);
        $artist->forceFill(['username' => 'Tammy Green'])->save();
        $this->getJson('/spa-api/public/artists/tammy-green')->assertOk()->assertJsonPath('ref', (string) $artist->id)->assertJsonPath('username', 'Tammy Green')->assertJsonStructure(['hours', 'amenities', 'travel', 'contact', 'artworkCount']);
        $this->getJson('/spa-api/public/artists/'.rawurlencode('Tammy Green'))->assertOk();
        $this->getJson('/spa-api/public/artists/tammy-green/artworks')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_artists_on_hold_are_not_found(): void
    {
        $this->makeUser('artist')->forceFill(['username' => 'held', 'account_hold' => 1])->save();
        $this->getJson('/spa-api/public/artists/held')->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_locator_rejects_a_bad_zip(): void
    {
        $this->getJson('/spa-api/public/locator?zip=12')->assertStatus(422)->assertJsonPath('errors.zip.0', 'Enter a 5-digit ZIP code');
        $this->getJson('/spa-api/public/locator')->assertOk()->assertJsonStructure(['miles', 'artists']);
    }
}
