<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Billing;

use App\Models\Subscription;
use App\Models\SubscriptionFailureLog;
use App\Models\SubscriptionPlanFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

final class BillingTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'collection', 'services.stripe.key' => null, 'services.stripe.secret' => null]);
        Mail::fake();
        foreach ([[1, 'Starter', 25], [2, 'Premium', 50], [3, 'Elite', 300], [4, 'Limited', 0]] as [$id, $name, $price]) {
            DB::table('subscription_plan')->updateOrInsert(['id' => $id], ['name' => $name, 'price' => $price, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function test_only_admins_reach_the_catalog_and_reports(): void
    {
        $this->getJson('/spa-api/billing/admin/plans')->assertUnauthorized();
        $this->actingAs($this->makeUser('artist'), 'artists')->getJson('/spa-api/billing/admin/plans')->assertForbidden();
        $this->actingAs($this->makeUser('sales'), 'sales')->getJson('/spa-api/billing/admin/report')->assertForbidden();

        $admin = $this->makeUser('admin');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/plans')->assertOk()->assertJsonCount(4, 'plans');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/report')->assertOk()->assertJsonStructure(['data', 'meta', 'totals' => ['listPrice', 'amountPaid', 'rows'], 'statuses']);
        $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/report/export?format=preview')->assertOk()->assertJsonPath('title', 'Subscriptions');
    }

    public function test_plan_rules_are_enforced_server_side(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin, 'admins')->postJson('/spa-api/billing/admin/plans', ['name' => '', 'price' => -1])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'price']);
        $this->actingAs($admin, 'admins')->postJson('/spa-api/billing/admin/plans', ['name' => 'premium', 'price' => 10])
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'This name is already used');
        $this->actingAs($admin, 'admins')->putJson('/spa-api/billing/admin/plans/4', ['name' => 'Limited', 'price' => 5])->assertStatus(422);

        $id = $this->actingAs($admin, 'admins')->postJson('/spa-api/billing/admin/plans', ['name' => 'Pro', 'price' => 99.5])->assertOk()->json('id');
        $this->assertDatabaseHas('subscription_plan', ['id' => $id, 'name' => 'Pro']);
        $this->actingAs($admin, 'admins')->deleteJson("/spa-api/billing/admin/plans/{$id}")->assertOk();
        $this->actingAs($admin, 'admins')->deleteJson('/spa-api/billing/admin/plans/4')->assertStatus(409);
    }

    public function test_feature_matrix_toggle_and_hide(): void
    {
        $admin = $this->makeUser('admin');
        $f = SubscriptionPlanFeature::create(['section' => 'USAGE', 'name' => 'Phone Support', 'sort_order' => 1, 'section_order' => 1, 'is_active' => true]);

        $this->actingAs($admin, 'admins')->postJson('/spa-api/billing/admin/features/toggle', ['planId' => 2, 'featureId' => $f->id, 'isEnabled' => true])
            ->assertOk()->assertJsonPath('message', 'Phone Support enabled for Premium.');
        $values = $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/plans')->json('sections.0.features.0.values');
        $this->assertTrue($values['2']);
        $this->assertFalse($values['1']);

        $this->actingAs($admin, 'admins')->putJson("/spa-api/billing/admin/features/{$f->id}", ['section' => 'USAGE', 'name' => 'Phone Support', 'isActive' => false])->assertOk();
        $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/plans')->assertJsonCount(0, 'sections');
        $this->actingAs($admin, 'admins')->getJson('/spa-api/billing/admin/plans?inactive=1')->assertJsonPath('sections.0.features.0.isActive', false);
    }

    public function test_admin_assigns_a_plan_and_grants_the_free_plan(): void
    {
        $admin = $this->makeUser('admin');
        $artist = $this->makeUser('artist');

        $this->actingAs($admin, 'admins')->postJson("/spa-api/billing/admin/artists/{$artist->id}/assign", ['planId' => 3, 'durationType' => 'years'])
            ->assertStatus(422)->assertJsonValidationErrors(['manualYears']);
        $this->actingAs($admin, 'admins')->postJson("/spa-api/billing/admin/artists/{$artist->id}/assign", ['planId' => 3, 'durationType' => 'years', 'manualYears' => 2, 'notes' => 'Promo'])
            ->assertOk()->assertJsonPath('subscription.planName', 'Elite')->assertJsonPath('subscription.isAdminAssigned', true);

        $this->assertSame(1, Subscription::where('user_id', $artist->id)->where('is_plan_active', 1)->count());
        $this->assertDatabaseHas('subscription_admin_logs', ['user_id' => $artist->id, 'new_plan_name' => 'Elite', 'action_type' => 'manual_assign', 'manual_years' => 2, 'notes' => 'Promo']);
        $this->assertDatabaseHas('subscription_success_logs', ['user_id' => $artist->id, 'plan_name' => 'Elite', 'amount_paid' => 0]);

        $this->actingAs($admin, 'admins')->postJson("/spa-api/billing/admin/artists/{$artist->id}/free-plan", [])->assertOk();
        $this->assertDatabaseHas('subscription_admin_logs', ['user_id' => $artist->id, 'action_type' => 'free_plan']);
        $this->actingAs($admin, 'admins')->getJson("/spa-api/billing/admin/logs?artistId={$artist->id}")->assertOk()->assertJsonPath('meta.total', 2);
        $this->actingAs($admin, 'admins')->postJson('/spa-api/billing/admin/artists/999999/assign', ['planId' => 1, 'durationType' => 'auto'])->assertNotFound();
    }

    public function test_sales_see_only_their_own_artists(): void
    {
        $sales = $this->makeUser('sales');
        $mine = $this->makeUser('artist', ['created_by' => $sales->id]);
        $this->makeUser('artist');

        $rows = $this->actingAs($sales, 'sales')->getJson('/spa-api/billing/sales/artists')->assertOk()->json('data');
        $this->assertSame([$mine->id], array_column($rows, 'id'));
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/billing/sales/artists')->assertForbidden();
    }

    public function test_failure_email_issues_a_fresh_retry_link(): void
    {
        $admin = $this->makeUser('admin');
        $artist = $this->makeUser('artist');
        $log = SubscriptionFailureLog::create([
            'subscription_id' => Subscription::where('user_id', $artist->id)->value('id'), 'user_id' => $artist->id, 'plan_name' => 'Premium',
            'payment_price' => 50, 'failure_code' => 'R01', 'failure_reason' => 'Insufficient Funds', 'retry_allowed' => true,
            'attempt_number' => 1, 'retry_token' => Str::random(64), 'status' => 'Pending', 'next_retry_at' => now()->addHour(),
        ]);
        $old = $log->retry_token;

        $this->actingAs($admin, 'admins')->postJson("/spa-api/billing/admin/logs/failure/{$log->id}/payment-link")->assertOk();
        $this->assertNotSame($old, $log->fresh()->retry_token);
        $this->getJson('/spa-api/billing/retry/'.$old)->assertOk()->assertJsonPath('state', 'invalid');
        $this->actingAs($artist, 'artists')->getJson('/spa-api/billing/retry/'.$log->fresh()->retry_token)->assertOk()->assertJsonPath('state', 'ok');

        $log->update(['status' => 'Resolved']);
        $this->actingAs($admin, 'admins')->postJson("/spa-api/billing/admin/logs/failure/{$log->id}/email")->assertStatus(422);
    }

    public function test_artist_overview_and_purchase_need_stripe(): void
    {
        $artist = $this->makeUser('artist');
        $this->actingAs($artist, 'artists')->getJson('/spa-api/billing/me')
            ->assertOk()->assertJsonPath('stripe.configured', false)->assertJsonStructure(['plans' => [['id', 'state']], 'banks', 'history', 'payments']);
        $this->actingAs($artist, 'artists')->postJson('/spa-api/billing/subscribe', ['planId' => 2])->assertStatus(503);
        $this->actingAs($artist, 'artists')->postJson('/spa-api/billing/subscribe', [])->assertStatus(422);
        $this->actingAs($this->makeUser('admin'), 'admins')->getJson('/spa-api/billing/me')->assertForbidden();
    }
}
