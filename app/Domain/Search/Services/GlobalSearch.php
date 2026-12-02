<?php

declare(strict_types=1);

namespace App\Domain\Search\Services;

use App\Domain\Search\Contracts\SearchGroupProvider;
use App\Domain\Search\DTOs\SearchContext;
use App\Domain\Search\DTOs\SearchGroup;
use App\Domain\Search\DTOs\SearchHit;
use App\Domain\Search\DTOs\SearchTerm;
use App\Domain\Search\Enums\SearchScope;
use App\Domain\Search\Groups\AppointmentsGroup;
use App\Domain\Search\Groups\ArtistRequestsGroup;
use App\Domain\Search\Groups\ArtistsGroup;
use App\Domain\Search\Groups\ArtworksGroup;
use App\Domain\Search\Groups\CustomersGroup;
use App\Domain\Search\Groups\MyAppointmentsGroup;
use App\Domain\Search\Groups\MyQuotesGroup;
use App\Domain\Search\Groups\PaymentsGroup;
use App\Domain\Search\Groups\QuotesGroup;
use App\Domain\Search\Groups\SalesGroup;
use App\Domain\Search\Groups\SubscriptionsGroup;
use Illuminate\Contracts\Container\Container;

/**
 * Global search (header box + ⌘K), ported from tattoome-next apps/api/src/modules/search.
 * Role-scoped: each role only sees records it could open from its own panel, and every hit
 * carries the panel path. Groups holding an exact id / code hit float to the top.
 */
final class GlobalSearch
{
    /** In display order. @var list<class-string<SearchGroupProvider>> */
    private const GROUPS = [
        ArtistsGroup::class,
        SalesGroup::class,
        ArtistRequestsGroup::class,
        SubscriptionsGroup::class,
        CustomersGroup::class,
        AppointmentsGroup::class,
        QuotesGroup::class,
        PaymentsGroup::class,
        ArtworksGroup::class,
        MyQuotesGroup::class,
        MyAppointmentsGroup::class,
    ];

    public function __construct(private readonly Container $container) {}

    /** @return list<SearchGroup> */
    public function search(SearchTerm $term, SearchScope $scope, SearchContext $ctx): array
    {
        if ($term->isEmpty()) {
            return [];
        }
        $groups = [];
        foreach (self::GROUPS as $class) {
            /** @var SearchGroupProvider $provider */
            $provider = $this->container->make($class);
            if (! $scope->includes($provider->type()) || ! $provider->visible($ctx)) {
                continue;
            }
            $group = $provider->search($term, $ctx, $scope->take());
            if ($group !== null) {
                $groups[] = $group;
            }
        }
        $top = fn (SearchGroup $g): int => max(0, ...array_map(fn (SearchHit $h): int => $h->rank, $g->items));
        // Stable: equal groups keep the display order.
        $indexed = array_keys($groups);
        usort($indexed, fn (int $a, int $b): int => [$top($groups[$b]), $a] <=> [$top($groups[$a]), $b]);

        return array_map(fn (int $i): SearchGroup => $groups[$i], $indexed);
    }
}
