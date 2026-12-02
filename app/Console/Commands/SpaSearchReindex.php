<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Spa\Search\SearchableAppointment;
use App\Models\Spa\Search\SearchableArtwork;
use App\Models\Spa\Search\SearchablePayment;
use App\Models\Spa\Search\SearchableQuote;
use App\Models\Spa\Search\SearchableUser;
use Illuminate\Console\Command;

/** Rebuilds the global search (⌘K) indexes: applies config/scout.php settings, then imports every row. */
final class SpaSearchReindex extends Command
{
    protected $signature = 'spa:search-reindex {--fresh : Empty each index before importing}';

    protected $description = 'Sync the Meilisearch index settings and (re)import every searchable record for the SPA global search';

    /** @var list<class-string> */
    private const MODELS = [
        SearchableUser::class,
        SearchableAppointment::class,
        SearchableQuote::class,
        SearchablePayment::class,
        SearchableArtwork::class,
    ];

    public function handle(): int
    {
        if (config('scout.driver') !== 'meilisearch') {
            $this->warn('SCOUT_DRIVER is not meilisearch: search uses the database, nothing to index.');

            return self::SUCCESS;
        }

        $this->call('scout:sync-index-settings');
        foreach (self::MODELS as $model) {
            if ($this->option('fresh')) {
                $this->call('scout:flush', ['model' => $model]);
            }
            $this->call('scout:import', ['model' => $model, '--chunk' => 500]);
        }
        $this->info('Search indexes rebuilt.');

        return self::SUCCESS;
    }
}
