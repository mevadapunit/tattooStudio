<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\PublicSite;

use App\Mail\AdvertiseThankYouMail;
use App\Mail\ContactAdminMail;
use App\Mail\ContactThankYouMail;
use App\Mail\ConventionThankYouMail;
use App\Models\AdvertiseHere;
use App\Models\ContactUs;
use App\Models\ConventionSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Public website forms: contact, advertise, convention (validation, captcha, honeypot, rows and mails). */
final class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        config(['mail.admin_address' => 'admin@example.com']);
    }

    /** @return array{captchaId: string, captchaAnswer: string} */
    private function captcha(bool $right = true): array
    {
        $id = $this->getJson('/spa-api/public/captcha')->assertOk()->json('id');
        $answer = (int) Cache::get("tm:captcha:{$id}");

        return ['captchaId' => $id, 'captchaAnswer' => (string) ($right ? $answer : ($answer + 1) % 100)];
    }

    /** @return array<string, mixed> */
    private function contact(array $over = []): array
    {
        return $over + ['userType' => 'artist', 'fullName' => 'Ann Ink', 'email' => 'ann@example.com', 'phone' => '+1 (562) 555-1234', 'message' => 'Hello there'] + $this->captcha();
    }

    public function test_contact_validates_with_the_reference_messages(): void
    {
        $this->postJson('/spa-api/public/contact', ['userType' => 'x', 'phone' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('errors.userType.0', 'Please select a user type.')
            ->assertJsonPath('errors.fullName.0', 'The full name field is required.')
            ->assertJsonPath('errors.phone.0', "This isn't a valid phone number for United States. Check the area code and digits.")
            ->assertJsonPath('errors.captchaAnswer.0', 'Please answer the security question');
    }

    public function test_a_wrong_captcha_answer_is_rejected_and_nothing_is_stored(): void
    {
        $this->postJson('/spa-api/public/contact', $this->contact($this->captcha(false)))->assertStatus(422)->assertJsonStructure(['errors' => ['captchaAnswer']]);
        $this->assertSame(0, ContactUs::query()->count());
        Mail::assertNothingSent();
    }

    public function test_contact_stores_the_message_and_sends_both_mails(): void
    {
        $this->postJson('/spa-api/public/contact', $this->contact())->assertOk()->assertJson(['ok' => true]);
        $row = ContactUs::query()->sole();
        $this->assertSame(['Ann Ink', 'ann@example.com', '5625551234', 'artist'], [$row->vFullName, $row->vEmail, $row->vPhone, $row->eUserType]);
        Mail::assertSent(ContactThankYouMail::class, fn ($m) => $m->hasTo('ann@example.com'));
        Mail::assertSent(ContactAdminMail::class, fn ($m) => $m->hasTo('admin@example.com'));
    }

    public function test_the_honeypot_pretends_success_and_drops_the_message(): void
    {
        $this->postJson('/spa-api/public/contact', $this->contact(['website' => 'http://spam.example']))->assertOk();
        $this->assertSame(0, ContactUs::query()->count());
        Mail::assertNothingSent();
    }

    public function test_one_email_is_capped_per_day(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/spa-api/public/contact', $this->contact())->assertOk();
        }
        $this->postJson('/spa-api/public/contact', $this->contact())->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
    }

    public function test_advertise_needs_an_image_and_stores_a_pending_request(): void
    {
        $base = ['contactPerson' => 'Bo', 'email' => 'bo@example.com', 'description' => 'Ad', 'link' => 'https://instagram.com/bo', 'consent' => '1'];
        $this->post('/spa-api/public/advertise', $base + $this->captcha(), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonPath('errors.image.0', 'The image field is required.');
        $this->post('/spa-api/public/advertise', ['link' => 'ftp://x'] + $base + $this->captcha(), ['Accept' => 'application/json'])->assertStatus(422)->assertJsonPath('errors.link.0', 'The link must be a valid URL.');

        $this->post('/spa-api/public/advertise', $base + ['image' => UploadedFile::fake()->image('ad.png')] + $this->captcha(), ['Accept' => 'application/json'])->assertOk();
        $ad = AdvertiseHere::query()->sole();
        $this->assertSame('Pending', $ad->status);
        Storage::disk('public')->assertExists($ad->image);
        Mail::assertSent(AdvertiseThankYouMail::class, fn ($m) => $m->hasTo('bo@example.com'));
    }

    public function test_convention_checks_dates_and_stores_a_pending_event_with_https_links(): void
    {
        $base = [
            'contactPerson' => 'Cy', 'contactEmail' => 'cy@example.com', 'eventName' => 'Ink Fest', 'streetAddress' => '1 Main St', 'city' => 'Long Beach',
            'state' => 'California', 'zip' => '90802', 'eventStartDate' => '2027-03-10', 'eventEndDate' => '2027-03-09', 'eventDescription' => 'Fun', 'consent' => '1',
            'facebook' => 'inkfest', 'eventWebsite' => 'www.inkfest.com', 'banner' => UploadedFile::fake()->image('b.jpg'),
        ];
        $this->post('/spa-api/public/convention', $base + $this->captcha(), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonPath('errors.eventEndDate.0', 'The event end date must be on or after the event start date.');

        $this->post('/spa-api/public/convention', ['eventEndDate' => '2027-03-12', 'banner' => UploadedFile::fake()->image('b.jpg')] + $base + $this->captcha(), ['Accept' => 'application/json'])->assertOk();
        $c = ConventionSubmission::query()->sole();
        $this->assertSame(['Pending', 'https://www.facebook.com/inkfest', 'https://www.inkfest.com'], [$c->eStatus, $c->vFacebook, $c->vWebsite]);
        Mail::assertSent(ConventionThankYouMail::class, fn ($m) => $m->hasTo('cy@example.com'));
    }
}
