<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Money;

use App\Mail\PaymentInvoiceMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

final class MoneyTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private User $artist;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection', 'services.stripe.secret' => null]);
        Mail::fake();
        $this->artist = $this->makeUser('artist');
        DB::statement("SET SESSION sql_mode=''"); // legacy artist_data has many NOT NULL columns without defaults
        DB::table('artist_data')->insert(['artist_id' => $this->artist->id, 'payment_method' => 'Cash,CC,Zelle', 'shop_percentage' => 40, 'cc_fees' => 3, 'cc_fees_percentage' => 3]);
        $this->customer = $this->makeUser('customer', ['email' => 'buyer@example.com']);
        DB::table('placements')->insertOrIgnore(['id' => 1, 'title' => 'Forearm']);
    }

    private function asArtist(?User $artist = null): self
    {
        return $this->actingAs($artist ?? $this->artist, 'artists');
    }

    private function walkIn(array $extra = []): int
    {
        return (int) $this->asArtist()->postJson('/spa-api/money/payments', $extra + [
            'customerId' => $this->customer->id, 'design' => 'Rose', 'placementId' => 1, 'price' => 300, 'amount' => 100, 'method' => 'cc', 'sendReceipt' => true,
        ])->assertOk()->json('id');
    }

    public function test_roles_and_front_desk(): void
    {
        $this->getJson('/spa-api/money/payments')->assertUnauthorized();
        $this->actingAs($this->customer, 'customers')->getJson('/spa-api/money/payments')->assertForbidden();
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/money/payments')->assertOk()->assertJsonStructure(['data', 'meta']);
        $this->actingAs($this->makeUser('sales'), 'sales')->getJson('/spa-api/money/payments/summary')->assertOk()->assertJsonPath('totals.count', 0);
    }

    public function test_walk_in_payment_records_the_log_split_and_card_fee(): void
    {
        $id = $this->walkIn();
        $p = DB::table('payments')->find($id);
        $this->assertSame(100.0, (float) $p->deposit_total);
        $this->assertSame(200.0, (float) $p->total_due);
        $this->assertSame(40.0, (float) $p->shop_percentage);
        $this->assertSame(60.0, (float) $p->artist_percentage);
        $this->assertSame(3.0, (float) $p->fees);
        $this->assertNotNull($p->appointment_id);
        $this->assertDatabaseHas('customer_conversions', ['artist_id' => $this->artist->id, 'user_id' => $this->customer->id]);
        Mail::assertSent(PaymentInvoiceMail::class);

        $show = $this->asArtist()->getJson("/spa-api/money/payments/{$id}")->assertOk();
        $show->assertJsonPath('status', 'PARTIAL')->assertJsonPath('totals.ccFeesPending', 3)->assertJsonPath('log.0.method', 'cc');

        $this->asArtist()->getJson('/spa-api/money/payments/summary')->assertOk()->assertJsonPath('totals.collected', 100)->assertJsonPath('totals.ccDue', 3);
        $this->asArtist()->getJson('/spa-api/money/payments?balance=due')->assertOk()->assertJsonPath('data.0.hasPendingCard', true);
    }

    public function test_validation_messages(): void
    {
        $this->asArtist()->postJson('/spa-api/money/payments', ['price' => 0, 'tips' => 5])
            ->assertStatus(422)->assertJsonValidationErrors(['customerId', 'design', 'price', 'method', 'tipMethod']);
        $this->asArtist()->postJson('/spa-api/money/payments', ['customerId' => $this->customer->id, 'design' => 'X', 'price' => 50, 'amount' => 80, 'method' => 'cash'])
            ->assertStatus(422)->assertJsonPath('errors.amount.0', "Paid can't be more than the price");
    }

    public function test_installments_reimbursement_and_archive(): void
    {
        $id = $this->walkIn();
        $this->asArtist()->postJson("/spa-api/money/payments/{$id}/installments", ['amount' => 500, 'method' => 'cash'])->assertStatus(422);
        $this->asArtist()->postJson("/spa-api/money/payments/{$id}/installments", ['amount' => 200, 'method' => 'cash', 'tips' => 20, 'tipMethod' => 'cash', 'sendReceipt' => false])
            ->assertOk()->assertJsonPath('message', 'Installment added — this payment is now paid in full.');
        $this->assertSame(0.0, (float) DB::table('payments')->where('id', $id)->value('total_due'));
        $this->assertSame(20.0, (float) DB::table('payments')->where('id', $id)->value('tips'));

        $this->asArtist()->postJson("/spa-api/money/payments/{$id}/installments/1/reimburse", ['reimbursed' => true])->assertStatus(400);
        $this->asArtist()->postJson("/spa-api/money/payments/{$id}/installments/0/reimburse", ['reimbursed' => true])->assertOk();
        $this->assertSame(0.0, (float) DB::table('payments')->where('id', $id)->value('fees'));

        $this->asArtist()->postJson('/spa-api/money/payments/archive', ['ids' => [$id]])->assertOk()->assertJsonPath('updated', 1);
        $this->asArtist()->getJson('/spa-api/money/payments/summary')->assertJsonPath('counts.archived', 1);

        $this->asArtist()->deleteJson("/spa-api/money/payments/{$id}/installments/1")->assertOk();
        $this->assertSame(0, (int) DB::table('payments')->where('id', $id)->value('isarchive'));
    }

    public function test_another_artists_payment_is_not_found(): void
    {
        $id = $this->walkIn();
        $other = $this->makeUser('artist');
        $this->asArtist($other)->getJson("/spa-api/money/payments/{$id}")->assertNotFound();
        $this->asArtist($other)->putJson("/spa-api/money/payments/{$id}", ['design' => 'x', 'price' => 10, 'date' => '2026-01-01'])->assertNotFound();
        $this->asArtist($other)->postJson('/spa-api/money/payments/archive', ['ids' => [$id]])->assertJsonPath('updated', 0);
        $sales = $this->makeUser('sales');
        $this->actingAs($sales, 'sales')->getJson("/spa-api/money/payments/{$id}")->assertNotFound();
    }

    public function test_reports_exports_and_invoice(): void
    {
        $id = $this->walkIn();
        $this->asArtist()->getJson('/spa-api/money/reports/cc-due')->assertOk()->assertJsonPath('rows.0.id', $id)->assertJsonPath('totals.ccFees', 3);
        $this->asArtist()->getJson('/spa-api/money/reports/payments')->assertOk()->assertJsonPath('rows.0.dueArtist', 57);
        $this->asArtist()->getJson('/spa-api/money/payments/export?format=preview')->assertOk()->assertJsonPath('title', 'Payments');
        $this->asArtist()->get("/spa-api/money/payments/{$id}/invoice.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $year = (int) now('America/Los_Angeles')->year;
        $this->asArtist()->getJson("/spa-api/money/reports/1099?year={$year}")->assertOk()->assertJsonPath('rows.0.totalPaid', 100)->assertJsonPath('pending', true);
        $this->asArtist()->postJson('/spa-api/money/reports/1099/clear-cc', ['year' => $year])->assertOk()->assertJsonPath('cleared', 1);
        $this->asArtist()->get("/spa-api/money/reports/1099/artists/{$this->artist->id}/pdf?year={$year}")->assertOk();
        $this->asArtist()->get("/spa-api/money/reports/1099/artists/{$this->makeUser('artist')->id}/pdf")->assertNotFound();
        $this->asArtist()->postJson('/spa-api/money/reports/1099/email', ['year' => $year, 'email' => 'nope'])->assertStatus(422);
    }

    public function test_expenses_crud_and_catalog(): void
    {
        $itemId = DB::table('expense_items_new')->insertGetId(['description' => 'Ink', 'expense_type' => 'Supplies', 'created_at' => now(), 'updated_at' => now()]);
        $this->asArtist()->postJson('/spa-api/money/expenses', [])->assertStatus(422)->assertJsonPath('errors.expenseItemId.0', 'Please select an expense item.');
        $id = $this->asArtist()->postJson('/spa-api/money/expenses', ['transactionDate' => '2026-11-02', 'paymentMethod' => 'Cash', 'amount' => 42.5, 'expenseItemId' => $itemId])->assertOk()->json('id');
        $this->assertDatabaseHas('expense', ['id' => $id, 'user_id' => $this->artist->id, 'expense_type' => 'Supplies', 'expense_items' => 'Ink']);
        $this->asArtist()->getJson('/spa-api/money/expenses')->assertOk()->assertJsonPath('data.0.category', 'SUPPLIES');
        $this->asArtist()->getJson('/spa-api/money/expenses/summary')->assertOk()->assertJsonPath('total', 42.5);
        $this->asArtist()->getJson('/spa-api/money/expenses/report')->assertOk()->assertJsonPath('groups.0.label', 'Supplies');
        $this->asArtist($this->makeUser('artist'))->deleteJson("/spa-api/money/expenses/{$id}")->assertNotFound();
        $this->asArtist()->getJson('/spa-api/money/expenses/catalog')->assertForbidden();

        $admin = $this->makeUser('admin');
        $this->actingAs($admin, 'admins')->postJson('/spa-api/money/expenses/catalog', ['description' => 'ink', 'category' => 'SUPPLIES'])->assertStatus(422);
        $this->actingAs($admin, 'admins')->putJson("/spa-api/money/expenses/catalog/{$itemId}", ['description' => 'Black ink', 'category' => 'SUPPLIES'])->assertOk();
        $this->assertDatabaseHas('expense', ['id' => $id, 'expense_items' => 'Black ink']);
        $this->asArtist()->deleteJson("/spa-api/money/expenses/{$id}")->assertOk();
    }

    public function test_card_payments_status_without_stripe(): void
    {
        $this->asArtist()->getJson('/spa-api/money/card-payments')->assertOk()->assertJsonPath('available', false);
        $this->asArtist()->postJson('/spa-api/money/card-payments/connect')->assertStatus(400);
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/money/card-payments')->assertForbidden();
    }
}
