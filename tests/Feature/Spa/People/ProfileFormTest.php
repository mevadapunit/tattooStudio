<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\People;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Artist › Shop profile (/artist-account/profile). */
final class ProfileFormTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
    }

    public function test_artist_saves_own_profile_hours_and_studio_password(): void
    {
        $style = (int) DB::table('styles')->insertGetId(['title' => 'Traditional']);
        $artist = $this->makeUser('artist');
        $hours = [];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $d) {
            $hours[$d] = ['closed' => $d === 'monday', 'from' => '10:00', 'to' => '18:30'];
        }
        $body = [
            'phone' => '5551234567', 'yearsInTrade' => 5, 'address' => '2 Oak Ave', 'country' => 'USA', 'state' => 'Texas', 'city' => 'Austin', 'zipcode' => '73301',
            'hourlyRate' => 150, 'shopPercentage' => 30, 'ccFees' => '1', 'ccFeesPercentage' => 3, 'shopName' => 'Oak Ink', 'shopEmail' => 'desk@oak.test',
            'depositAmount' => 75, 'paymentMethods' => ['Cash'], 'specialties' => [$style], 'languages' => ['English'],
            'amenities' => array_fill_keys(['walkInWelcome', 'certifiedProfessionals', 'consultationAvailable', 'parking', 'airConditioned', 'waterAvailable', 'coffeeAvailable', 'maskWorn', 'vaccinatedStaff', 'wheelchairAccessible', 'bikeParking', 'wifiAvailable', 'artistOfTheYear'], true),
            'introVideoType' => 'LINK', 'introVideoLink' => 'https://youtu.be/abc', 'hours' => $hours,
        ];

        $hours['tuesday']['to'] = '09:00';
        $this->actingAs($artist, 'artists')->putJson('/spa-api/artist-account/profile', ['hours' => $hours] + $body)
            ->assertStatus(422)->assertJsonPath('errors', fn ($e) => isset($e['hours.tuesday.to']));

        $this->actingAs($artist, 'artists')->putJson('/spa-api/artist-account/profile', $body)->assertOk()->assertJsonPath('message', 'Profile updated successfully.');
        $this->assertDatabaseHas('time_tables', ['user_id' => $artist->id, 'monday_from' => '00:00', 'tuesday_to' => '18:30']);
        $this->assertDatabaseHas('artist_data', ['artist_id' => $artist->id, 'shop_name' => 'Oak Ink', 'introduction_video_type' => 'link']);

        $this->actingAs($artist, 'artists')->getJson('/spa-api/artist-account/profile')->assertOk()
            ->assertJsonPath('profile.hours.monday.closed', true)->assertJsonPath('profile.introVideoType', 'LINK');

        $this->actingAs($artist, 'artists')->putJson('/spa-api/artist-account/profile/studio-password', ['password' => 'frontdesk1'])->assertOk()->assertJsonPath('studioAdminActive', true);
        $this->assertNotNull(DB::table('artist_data')->where('artist_id', $artist->id)->value('shop_password'));
    }

    public function test_others_cannot_use_the_artist_profile(): void
    {
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/artist-account/profile')->assertForbidden();
        $this->assertInstanceOf(User::class, $this->makeUser('artist'));
    }
}
