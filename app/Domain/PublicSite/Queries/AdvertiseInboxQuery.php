<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Queries;

use App\Domain\PublicSite\Enums\ReviewStatus;
use App\Models\AdvertiseHere;
use Illuminate\Database\Eloquent\Builder;

/** Admin › Advertise requests: by status, searched over company, contact, email and website. */
final class AdvertiseInboxQuery
{
    /** @return Builder<AdvertiseHere> */
    public function build(string $status = 'all', string $search = ''): Builder
    {
        $q = AdvertiseHere::query();
        if ($status !== 'all') {
            $q->where('status', ReviewStatus::fromApi($status)->value);
        }
        $search = trim($search);
        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $q->where(fn (Builder $w) => $w->where('company_name', 'like', $term)
                ->orWhere('contact_person', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('website', 'like', $term));
        }

        return $q;
    }

    /** @return array{all: int, PENDING: int, APPROVED: int, REJECTED: int} */
    public function counts(): array
    {
        $by = AdvertiseHere::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $out = ['all' => 0];
        foreach (ReviewStatus::cases() as $s) {
            $out[$s->api()] = (int) ($by[$s->value] ?? 0);
            $out['all'] += $out[$s->api()];
        }

        return $out;
    }
}
