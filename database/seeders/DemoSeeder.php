<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts for every role so a fresh clone can be explored straight away.
 * All use the password "Demo1234!" (see README › Demo accounts). Never run in production.
 */
final class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo1234!';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder refuses to run in production.');

            return;
        }

        $password = Hash::make(self::PASSWORD);
        $now = Carbon::now();

        $admin = $this->user('admin', 'Demo Admin', 'demo_admin', 'admin@example.com', $password);
        $sales = $this->user('sales', 'Demo Sales', 'demo_sales', 'sales@example.com', $password, ['created_by' => $admin]);
        $artist = $this->user('artist', 'Demo Artist', 'demo_artist', 'artist@example.com', $password, [
            'artist_verified' => 'Verified',
            'created_by' => $sales,
            'phone' => '5555550100',
            'city' => 'Long Beach',
            'state' => 'CA',
            'zipcode' => '90806',
        ]);
        $this->user('customer', 'Demo Customer', 'demo_customer', 'customer@example.com', $password, [
            'phone' => '5555550101',
            'state' => 'CA',
            'zipcode' => '90802',
            'email_verified_at' => $now,
        ]);

        // Shop details + Studio Admin (front desk) login: studio@example.com / Demo1234!
        DB::table('artist_data')->updateOrInsert(['artist_id' => $artist], [
            'shop_name' => 'Demo Ink Studio',
            'shop_email' => 'studio@example.com',
            'shop_password' => $password,
            'deposit_amount' => '50',
            'hourly_rate' => '150',
            'updated_at' => $now,
            'created_at' => $now,
        ]);

        $day = ['from' => '09:00', 'to' => '17:00'];
        DB::table('time_tables')->updateOrInsert(['user_id' => $artist], [
            'sunday_from' => '00:00', 'sunday_to' => '00:00',
            'monday_from' => $day['from'], 'monday_to' => $day['to'],
            'tuesday_from' => $day['from'], 'tuesday_to' => $day['to'],
            'wednesday_from' => $day['from'], 'wednesday_to' => $day['to'],
            'thrusday_from' => $day['from'], 'thrusday_to' => $day['to'], // column names as in the schema
            'friday_from' => $day['from'], 'friday_to' => $day['to'],
            'saterday_from' => $day['from'], 'saterday_to' => $day['to'],
            'updated_at' => $now,
            'created_at' => $now,
        ]);

        // An active Premium plan so every artist feature is unlocked.
        $premium = DB::table('subscription_plan')->where('name', 'Premium')->value('id');
        if ($premium !== null) {
            DB::table('subscriptions')->updateOrInsert(['user_id' => $artist, 'subscription_id' => $premium], [
                'plan_name' => 'Premium',
                'subscription_plan' => 0,
                'amount_paid' => 0,
                'is_plan_active' => 1,
                'status' => 'Active',
                'is_admin_assigned' => 1,
                'subscription_date' => $now->toDateString(),
                'expires_at' => $now->copy()->addYear(),
                'updated_at' => $now,
                'created_at' => $now,
            ]);
        }

        $this->command?->info('Demo accounts ready (password '.self::PASSWORD.'): admin@ / sales@ / artist@ / customer@ / studio@example.com');
    }

    /** @param array<string, mixed> $extra */
    private function user(string $type, string $name, string $username, string $email, string $password, array $extra = []): int
    {
        DB::table('users')->updateOrInsert(['email' => $email], [
            'type' => $type,
            'name' => $name,
            'username' => $username,
            'password' => $password,
            'status' => 1,
            'account_hold' => 0,
            'updated_at' => now(),
            'created_at' => now(),
        ] + $extra);

        return (int) DB::table('users')->where('email', $email)->value('id');
    }
}
