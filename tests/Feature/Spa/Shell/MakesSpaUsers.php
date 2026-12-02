<?php

declare(strict_types=1);

namespace Tests\Feature\Spa\Shell;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Users for the shell tests (dashboard, notifications). */
trait MakesSpaUsers
{
    protected function makeUser(string $type, array $attrs = []): User
    {
        $user = User::factory()->create(['type' => $type, 'username' => fake()->unique()->userName(), 'status' => 1, 'account_hold' => 0] + $attrs);
        if ($type === 'artist') {
            // A signed agreement and a paid plan, so the artist middleware lets requests through.
            $user->forceFill(['artist_verified' => 'Verified'])->save();
            DB::table('subscriptions')->insert([
                'user_id' => $user->id,
                'subscription_id' => 1,
                'plan_name' => 'Premium',
                'status' => 'Active',
                'is_plan_active' => 1,
                'expires_at' => now()->addYear(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $user;
    }

    protected function makeAppointment(User $artist, User $customer, array $attrs = []): int
    {
        return (int) DB::table('appointments')->insertGetId($attrs + [
            'artist_id' => $artist->id,
            'user_id' => $customer->id,
            'design_name' => 'Rose',
            'appointment_identifier' => strtoupper(fake()->bothify('??##??##')),
            'start_datetime' => now('America/Los_Angeles')->addDays(3),
            'end_datetime' => now('America/Los_Angeles')->addDays(3)->addHours(2),
            'appointment_status' => 'CONFIRMED',
            'isarchive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
