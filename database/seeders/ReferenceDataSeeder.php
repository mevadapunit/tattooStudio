<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lookup data the app needs to work: plans and their feature matrix, tattoo styles, subjects,
 * placements and the body-map mapping, lead sources, expense categories and tutorials.
 * Loaded from database/seeders/reference/<table>.json (exported from production, no personal data).
 * Safe to re-run: rows are upserted by id.
 */
final class ReferenceDataSeeder extends Seeder
{
    private const TABLES = [
        'subscription_plan',
        'subscription_plan_features',
        'subscription_plan_feature_values',
        'styles',
        'subjects',
        'placements',
        'body_placement_mappings',
        'lead_source',
        'ExpenseItems',
        'expense_items_new',
        'tutorials',
    ];

    public function run(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $this->command?->warn("Skipping {$table}: table not found.");

                continue;
            }

            /** @var list<array<string, mixed>> $rows */
            $rows = json_decode((string) file_get_contents(database_path("seeders/reference/{$table}.json")), true, flags: JSON_THROW_ON_ERROR);
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table($table)->upsert($chunk, ['id']);
            }
            $this->command?->info(sprintf('%-34s %d rows', $table, count($rows)));
        }
    }
}
