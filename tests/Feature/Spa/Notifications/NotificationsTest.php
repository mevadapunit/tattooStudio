<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Spa\Shell\MakesSpaUsers;
use Tests\TestCase;

final class NotificationsTest extends TestCase
{
    use MakesSpaUsers;
    use RefreshDatabase;

    private function notify(User $to, string $title, int $read = 0): int
    {
        return (int) DB::table('notifications')->insertGetId([
            'receiver_id' => $to->id,
            'sender_id' => null,
            'title' => $title,
            'message' => "About {$title}",
            'eRead' => $read,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_the_inbox_lists_only_my_notifications_with_the_unread_filter(): void
    {
        $me = $this->makeUser('customer');
        $this->notify($me, 'New quote');
        $this->notify($me, 'Old news', 1);
        $this->notify($this->makeUser('customer'), 'Not mine');

        $this->actingAs($me, 'customers')->getJson('/spa-api/notifications')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('unread', 1);
        $this->actingAs($me, 'customers')->getJson('/spa-api/notifications?unread=1')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'New quote')->assertJsonPath('data.0.isRead', false);
        $this->actingAs($me, 'customers')->getJson('/spa-api/notifications/unread-count')->assertOk()->assertJsonPath('count', 1);
    }

    public function test_someone_elses_notification_is_a_404(): void
    {
        $me = $this->makeUser('customer');
        $theirs = $this->notify($this->makeUser('customer'), 'Private');

        $this->actingAs($me, 'customers')->postJson("/spa-api/notifications/{$theirs}/read")->assertStatus(404);
        $this->actingAs($me, 'customers')->deleteJson("/spa-api/notifications/{$theirs}")->assertStatus(404);
        $this->assertSame(0, (int) DB::table('notifications')->where('id', $theirs)->value('eRead'));
    }

    public function test_read_all_and_bulk_delete_touch_only_my_rows(): void
    {
        $me = $this->makeUser('admin');
        $a = $this->notify($me, 'A');
        $b = $this->notify($me, 'B');
        $theirs = $this->notify($this->makeUser('admin'), 'C');

        $this->actingAs($me, 'admins')->postJson('/spa-api/notifications/read-all')->assertOk()->assertJsonPath('updated', 2);
        $this->assertSame(0, (int) DB::table('notifications')->where('id', $theirs)->value('eRead'));

        $this->actingAs($me, 'admins')->postJson('/spa-api/notifications/delete', ['ids' => [$a, $b, $theirs]])
            ->assertOk()->assertJsonPath('deleted', 2);
        $this->assertTrue(DB::table('notifications')->where('id', $theirs)->exists());
    }

    public function test_bulk_delete_needs_ids(): void
    {
        $this->actingAs($this->makeUser('admin'), 'admins')->postJson('/spa-api/notifications/delete', ['ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('ids');
    }
}
