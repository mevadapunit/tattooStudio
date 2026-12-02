<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed — lookup data, the public website pages, and demo accounts (not in production).
     */
    public function run(): void
    {
        $this->call([
            ReferenceDataSeeder::class,
            SitePagesSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
