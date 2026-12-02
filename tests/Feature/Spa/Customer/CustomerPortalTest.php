<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Customer;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

/** Customer portal (`/spa-api/customer/*`): access, scoping, validation and the booking flow. */
final class CustomerPortalTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private User $artist;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection']);
        Mail::fake();
        $this->artist = $this->makeUser('artist', ['name' => 'Ari Artist']);
        $this->customer = $this->makeUser('customer', ['name' => 'Cara Client']);
        DB::table('artist_data')->insert(['artist_id' => $this->artist->id, 'deposit_amount' => 50, 'shop_name' => 'Ink Co', 'created_at' => now(), 'updated_at' => now()]);
        // Open every day 09:00–18:00 so slot tests don't depend on the weekday.
        $hours = [];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thrusday', 'friday', 'saterday'] as $d) {
            $hours["{$d}_from"] = '09:00';
            $hours["{$d}_to"] = '18:00';
        }
        DB::table('time_tables')->insert(['user_id' => $this->artist->id, 'created_at' => now(), 'updated_at' => now()] + $hours);
    }

    private function quote(User $customer, array $attrs = []): int
    {
        return (int) DB::table('quotes')->insertGetId($attrs + [
            'artist_id' => $this->artist->id,
            'user_id' => $customer->id,
            'design_name' => 'Rose',
            'size' => 'Full Back',
            'color' => 'Color',
            'quote_type' => 0,
            'isarchive' => 0,
            'status' => 'PriceProposed',
            'provide_price' => 300,
            'deposit_required' => 'Yes',
            'deposit_amount' => 50,
            'estimate_time' => '2',
            'booking_identifier' => 'BK'.fake()->unique()->bothify('##########'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function asCustomer(?User $user = null): self
    {
        return $this->actingAs($user ?? $this->customer, 'customers');
    }

    public function test_guests_and_other_roles_are_kept_out(): void
    {
        $this->getJson('/spa-api/customer/quotes')->assertStatus(401);
        $this->actingAs($this->artist, 'artists')->getJson('/spa-api/customer/quotes')->assertStatus(403);
    }

    public function test_quotes_list_is_scoped_to_the_signed_in_customer(): void
    {
        $mine = $this->quote($this->customer);
        $other = $this->quote($this->makeUser('customer'));

        $this->asCustomer()->getJson('/spa-api/customer/quotes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine)
            ->assertJsonPath('data.0.status', 'PRICE_PROPOSED')
            ->assertJsonPath('data.0.action', 'book');
        $this->asCustomer()->getJson("/spa-api/customer/quotes/{$other}")->assertNotFound();
        $this->asCustomer()->getJson('/spa-api/customer/quotes/counts')->assertOk()->assertJsonPath('priced', 1);
    }

    public function test_quote_request_is_validated_and_tells_the_artist(): void
    {
        $this->asCustomer()->postJson('/spa-api/customer/quotes', ['artistId' => $this->artist->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.designName.0', 'Give your design a name')
            ->assertJsonPath('errors.size.0', 'Select a size');

        $this->asCustomer()->postJson('/spa-api/customer/quotes', [
            'artistId' => $this->artist->id,
            'designName' => 'Koi',
            'size' => 'Full Back',
            'color' => 'Color',
            'ageGroup' => '18-30',
            'budget' => 'Over $1000',
            'whenGetTattooed' => 'Next week',
            'frontBackView' => 'front-forearm-left,front-forearm-right',
        ])->assertStatus(422)->assertJsonPath('errors.frontBackView.0', 'Pick one body area, or two on the chest, stomach or back');

        $this->asCustomer()->postJson('/spa-api/customer/quotes', [
            'artistId' => $this->artist->id,
            'designName' => 'Koi',
            'size' => 'Full Back',
            'color' => 'Color',
            'ageGroup' => '18-30',
            'budget' => 'Over $1000',
            'whenGetTattooed' => 'Next week',
        ])->assertCreated();

        $this->assertDatabaseHas('quotes', ['design_name' => 'Koi', 'user_id' => $this->customer->id, 'status' => 'Requested', 'deposit_required' => 'Yes']);
        $this->assertDatabaseHas('notifications', ['receiver_id' => $this->artist->id, 'title' => 'New Tattoo Quote Request: Koi']);
    }

    public function test_book_deposit_reschedule_and_cancel(): void
    {
        $quote = $this->quote($this->customer);
        $day = now('America/Los_Angeles')->addDays(3)->format('Y-m-d');

        $slots = $this->asCustomer()->getJson("/spa-api/customer/quotes/{$quote}/slots?date={$day}")->assertOk()->json();
        $this->assertSame('09:00', $slots['slots'][0]['time']);
        $this->assertSame('11:00', $slots['slots'][0]['endTime']);

        $booked = $this->asCustomer()->postJson("/spa-api/customer/quotes/{$quote}/book", ['date' => $day, 'time' => '10:00'])
            ->assertCreated()
            ->assertJsonPath('status', 'BOOKED_DEPOSIT_REQUIRED')
            ->json();
        $ref = $booked['identifier'];
        $this->assertDatabaseHas('quotes', ['id' => $quote, 'status' => 'AppointmentBooked']);

        // The slot is gone for the next customer, and the quote can't be booked twice.
        $this->asCustomer()->postJson("/spa-api/customer/quotes/{$quote}/book", ['date' => $day, 'time' => '13:00'])->assertStatus(409);

        $this->asCustomer()->postJson("/spa-api/customer/appointments/{$ref}/deposit", ['paymentMethod' => 'Zelle'])
            ->assertStatus(422)->assertJsonPath('errors.transactionId.0', 'Add a receipt photo or the confirmation number');
        $this->asCustomer()->postJson("/spa-api/customer/appointments/{$ref}/deposit", ['paymentMethod' => 'Zelle', 'transactionId' => 'ZL123'])
            ->assertOk()->assertJsonPath('appointment.status', 'DEPOSIT_SUBMITTED')->assertJsonPath('appointment.depositPaid', 50);

        $this->asCustomer()->postJson("/spa-api/customer/appointments/{$ref}/reschedule", ['date' => $day, 'time' => '14:00'])
            ->assertOk()->assertJsonPath('appointment.status', 'DEPOSIT_SUBMITTED')->assertJsonPath('appointment.rescheduleCount', 1);

        $this->asCustomer()->postJson("/spa-api/customer/appointments/{$ref}/cancel", ['reason' => 'Plans changed'])
            ->assertOk()->assertJsonPath('appointment.status', 'CANCELLED')->assertJsonPath('appointment.canCancel', false);
        $this->assertDatabaseHas('quotes', ['id' => $quote, 'status' => 'CancelledAppointment']);

        // Someone else's appointment is a 404.
        $this->asCustomer($this->makeUser('customer'))->getJson("/spa-api/customer/appointments/{$ref}")->assertNotFound();
    }

    public function test_confirm_only_from_cleared_statuses(): void
    {
        $id = $this->makeAppointment($this->artist, $this->customer, ['appointment_status' => 'BOOKED_DEPOSIT_REQUIRED', 'appointment_identifier' => 'CONFIRM00001']);
        $this->asCustomer()->postJson('/spa-api/customer/appointments/CONFIRM00001/confirm')->assertStatus(409);

        DB::table('appointments')->where('id', $id)->update(['appointment_status' => 'DEPOSIT_VERIFIED']);
        $this->asCustomer()->postJson('/spa-api/customer/appointments/CONFIRM00001/confirm')
            ->assertOk()->assertJsonPath('appointment.status', 'CONFIRMED')->assertJsonPath('already', false);
    }

    public function test_artist_directory_and_profile(): void
    {
        $this->asCustomer()->getJson('/spa-api/customer/artists?q=Ari')->assertOk()->assertJsonPath('data.0.id', $this->artist->id);
        $this->asCustomer()->getJson("/spa-api/customer/artists/{$this->artist->id}")->assertOk()->assertJsonPath('shopName', 'Ink Co');
        $this->asCustomer()->getJson('/spa-api/customer/artists?zip=123')->assertStatus(422);

        DB::table('users')->where('id', $this->artist->id)->update(['account_hold' => 1]);
        $this->asCustomer()->getJson("/spa-api/customer/artists/{$this->artist->id}")->assertNotFound();
    }

    public function test_profile_update_validates_and_saves(): void
    {
        $this->asCustomer()->putJson('/spa-api/customer/profile', ['firstName' => 'Cara'])
            ->assertStatus(422)->assertJsonPath('errors.zipcode.0', 'Enter a 5-digit ZIP code');
        $this->asCustomer()->putJson('/spa-api/customer/profile', ['firstName' => 'Cara', 'lastName' => 'Lee', 'state' => 'CA', 'zipcode' => '90210', 'phone' => '(555) 123-4567', 'sex' => 'FEMALE'])
            ->assertOk()->assertJsonPath('profile.name', 'Cara Lee')->assertJsonPath('profile.phone', '5551234567');
    }
}
