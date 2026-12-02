<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\People;

use App\Mail\ArtistAgreementSignedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Artist › License agreement (/studio/agreement) and the public account-hold check. */
final class AgreementTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        Mail::fake();
        Storage::fake('public');
    }

    public function test_only_artists_reach_the_agreement(): void
    {
        $this->getJson('/spa-api/artist-account/agreement')->assertUnauthorized();
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/artist-account/agreement')->assertForbidden();
    }

    public function test_an_unverified_artist_signs_once_and_everyone_is_emailed(): void
    {
        $this->makeUser('admin');
        $artist = $this->makeUser('artist');
        $artist->forceFill(['artist_verified' => 'Pending'])->save();
        $this->actingAs($artist, 'artists');

        $this->getJson('/spa-api/artist-account/agreement')->assertOk()->assertJsonPath('signed', false)->assertJsonPath('agreement', null);

        $this->postJson('/spa-api/artist-account/agreement', ['signature' => 'data:image/png;base64,AAAA', 'agree' => true])
            ->assertUnprocessable()->assertJsonPath('errors.signature.0', 'Please draw your signature again.');
        $this->postJson('/spa-api/artist-account/agreement', ['signature' => 'data:image/png;base64,'.self::PNG_1PX])
            ->assertUnprocessable()->assertJsonPath('errors.agree.0', 'You must agree to the terms by checking the box.');

        $this->postJson('/spa-api/artist-account/agreement', ['signature' => 'data:image/png;base64,'.self::PNG_1PX, 'agree' => true])
            ->assertOk()->assertJsonPath('message', 'Agreement signed successfully. Welcome aboard!');

        $this->assertSame('Verified', $artist->fresh()->artist_verified);
        $this->assertDatabaseHas('artist_agreements', ['artist_id' => $artist->id, 'artist_email' => strtolower($artist->email)]);
        Mail::assertSent(ArtistAgreementSignedMail::class, 2);
        $this->assertDatabaseCount('agreement_mail_logs', 2);

        $this->getJson('/spa-api/artist-account/agreement')->assertOk()->assertJsonPath('signed', true);
        $this->postJson('/spa-api/artist-account/agreement', ['signature' => 'data:image/png;base64,'.self::PNG_1PX, 'agree' => true])
            ->assertStatus(409)->assertJsonPath('error.code', 'ALREADY_SIGNED');
    }

    public function test_hold_endpoint_reports_the_signed_in_artist(): void
    {
        $this->getJson('/spa-api/artist-account/hold')->assertOk()->assertJsonPath('signedIn', false)->assertJsonPath('held', false);

        $artist = $this->makeUser('artist');
        $artist->forceFill(['account_hold' => 1])->save();
        $this->actingAs($artist, 'artists')->getJson('/spa-api/artist-account/hold')->assertOk()->assertJsonPath('held', true);
    }
}
