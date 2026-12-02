<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\People;

use App\Models\ArtistData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Admin / Sales artist create + edit form (ArtistFormController). */
final class ArtistFormTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private int $styleId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection', 'services.openrouter.api_key' => null]);
        Mail::fake();
        Storage::fake('public');
        $this->styleId = (int) DB::table('styles')->insertGetId(['title' => 'Traditional']);
    }

    /** @return array<string, mixed> */
    private function profile(array $over = []): array
    {
        $hours = [];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $d) {
            $hours[$d] = ['closed' => $d === 'sunday', 'from' => '09:00', 'to' => '17:00'];
        }

        return $over + [
            'phone' => '(555) 123-4567', 'yearsInTrade' => 3,
            'address' => '1 Main St', 'address2' => '', 'country' => 'USA', 'state' => 'California', 'city' => 'Los Angeles', 'zipcode' => '90001',
            'hourlyRate' => 120, 'shopPercentage' => 40, 'ccFees' => '2', 'ccFeesPercentage' => 3,
            'shopName' => 'Ink House', 'shopEmail' => 'desk@inkhouse.test', 'shopWebsite' => '',
            'depositAmount' => 50, 'zelleEmail' => '', 'zellePhone' => '', 'paypalName' => '', 'paymentMethods' => ['Cash', 'CC'],
            'specialties' => [$this->styleId],
            'amenities' => ['walkInWelcome' => true, 'certifiedProfessionals' => true, 'consultationAvailable' => true, 'parking' => true, 'airConditioned' => true, 'waterAvailable' => true, 'coffeeAvailable' => true, 'maskWorn' => false, 'vaccinatedStaff' => true, 'wheelchairAccessible' => true, 'bikeParking' => true, 'wifiAvailable' => true, 'artistOfTheYear' => false],
            'languages' => ['English'], 'wontDo' => ['Eyes'], 'uniqueOfferings' => [],
            'introVideoType' => null, 'introVideoLink' => '', 'matterportVirtualTour' => '',
            'bbpExpiration' => '', 'licenseExpiration' => '2030-05',
            'hours' => $hours,
        ];
    }

    private function newArtist(array $over = []): array
    {
        return $this->profile($over) + ['name' => 'Ada Ink', 'username' => 'ada.ink', 'email' => 'ada@ink.test', 'password' => ''];
    }

    public function test_only_admin_and_sales_reach_the_form(): void
    {
        $this->postJson('/spa-api/artists', $this->newArtist())->assertUnauthorized();
        $this->actingAs($this->makeUser('artist'), 'artists')->postJson('/spa-api/artists', $this->newArtist())->assertForbidden();
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/artists/form/options')->assertOk()->assertJsonPath('styles.0.title', 'Traditional');
    }

    public function test_admin_creates_an_artist_with_invite_plan_and_hours(): void
    {
        $admin = $this->makeUser('admin');
        $id = $this->actingAs($admin, 'admins')->postJson('/spa-api/artists', $this->newArtist())
            ->assertCreated()->assertJsonPath('message', 'New artist added successfully.')->json('id');

        $artist = User::query()->findOrFail($id);
        $this->assertSame('artist', $artist->type);
        $this->assertSame('5551234567', $artist->phone);
        $this->assertSame(0, (int) $artist->created_by);
        $this->assertDatabaseHas('artist_data', ['artist_id' => $id, 'shop_name' => 'Ink House', 'payment_method' => 'Cash,CC', 'mask_worn' => 'no', 'license_expiration' => '2030-05-31']);
        $this->assertDatabaseHas('time_tables', ['user_id' => $id, 'sunday_from' => '00:00', 'monday_from' => '09:00']);
        $this->assertDatabaseHas('subscriptions', ['user_id' => $id, 'plan_name' => 'Limited', 'is_plan_active' => 1]);
        $this->assertDatabaseHas('password_invites', ['email' => 'ada@ink.test']);
    }

    public function test_create_validation_messages_and_availability(): void
    {
        $admin = $this->makeUser('admin', ['email' => 'taken@ink.test']);
        $this->actingAs($admin, 'admins')->postJson('/spa-api/artists', $this->newArtist([
            'email' => 'taken@ink.test', 'zipcode' => '12', 'phone' => '123', 'specialties' => [], 'paymentMethods' => [], 'password' => 'short',
        ]))->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'This email is already registered as an Admin account.')
            ->assertJsonPath('errors.zipcode.0', 'Enter a 5-digit ZIP code')
            ->assertJsonPath('errors.phone.0', 'This number is too short for United States (10 digits)')
            ->assertJsonPath('errors.specialties.0', 'Choose at least one specialty')
            ->assertJsonPath('errors.paymentMethods.0', 'Select at least one payment option')
            ->assertJsonPath('errors.password.0', 'At least 8 characters');

        $this->actingAs($admin, 'admins')->getJson('/spa-api/artists/availability?email=taken@ink.test&username=fresh_name')
            ->assertOk()->assertJsonPath('email.available', false)->assertJsonPath('username.available', true);
    }

    public function test_sales_edits_only_their_own_artists(): void
    {
        $sales = $this->makeUser('sales');
        $id = $this->actingAs($sales, 'sales')->postJson('/spa-api/artists', $this->newArtist())->assertCreated()->json('id');
        $this->assertSame($sales->id, (int) User::query()->find($id)->created_by);

        $this->actingAs($sales, 'sales')->getJson("/spa-api/artists/{$id}/form")->assertOk()->assertJsonPath('profile.shopName', 'Ink House');
        $this->actingAs($sales, 'sales')->putJson("/spa-api/artists/{$id}", $this->profile(['shopName' => 'Ink Palace']))->assertOk();
        $this->assertDatabaseHas('artist_data', ['artist_id' => $id, 'shop_name' => 'Ink Palace']);

        $other = $this->makeUser('sales');
        $this->actingAs($other, 'sales')->getJson("/spa-api/artists/{$id}/form")->assertNotFound();
        $this->actingAs($other, 'sales')->putJson("/spa-api/artists/{$id}", $this->profile())->assertNotFound();
    }

    public function test_files_and_studio_admin_password(): void
    {
        $admin = $this->makeUser('admin');
        $id = $this->actingAs($admin, 'admins')->postJson('/spa-api/artists', $this->newArtist())->json('id');

        $this->actingAs($admin, 'admins')->post("/spa-api/artists/{$id}/files/bbp", ['file' => UploadedFile::fake()->create('bbp.pdf', 20, 'application/pdf'), 'expiresOn' => '2027-01-28'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('isPdf', true);
        $data = ArtistData::query()->where('artist_id', $id)->firstOrFail();
        $this->assertSame('2027-01-28', substr((string) $data->bbp_expiration, 0, 10));
        Storage::disk('public')->assertExists('blood_borne/'.$data->blood_borne);

        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/artists/{$id}/files/bbp")->assertOk();
        $this->assertNull(ArtistData::query()->where('artist_id', $id)->value('bbp_expiration'));

        $this->actingAs($admin, 'admins')->putJson("/spa-api/artists/{$id}/studio-password", ['password' => '123'])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'Studio Admin password must be at least 6 characters');
        $this->actingAs($admin, 'admins')->putJson("/spa-api/artists/{$id}/studio-password", ['password' => 'desk-pass'])
            ->assertOk()->assertJsonPath('studioAdminActive', true);
        $this->actingAs($admin, 'admins')->putJson("/spa-api/artists/{$id}/studio-password", ['password' => null])
            ->assertOk()->assertJsonPath('studioAdminActive', false);
    }

    public function test_date_reading_degrades_without_a_key(): void
    {
        config(['services.openrouter.api_key' => null]);
        $admin = $this->makeUser('admin');
        $res = $this->actingAs($admin, 'admins')->post('/spa-api/artists/extract-date', ['kind' => 'bbp', 'file' => UploadedFile::fake()->image('blank.png', 40, 40)], ['Accept' => 'application/json']);
        // Without an AI key (and nothing readable on a blank image) the form asks for the date by hand.
        $this->assertContains($res->status(), [422]);
        $this->assertStringContainsString('Please enter it manually', (string) $res->json('error.message'));
    }
}
