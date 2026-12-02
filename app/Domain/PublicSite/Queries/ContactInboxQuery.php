<?php

declare(strict_types=1);

namespace App\Domain\PublicSite\Queries;

use App\Domain\PublicSite\Enums\ContactUserType;
use App\Models\ContactUs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Admin › Contact inbox: messages filtered by type, received date range and a search over name, email, phone and text. */
final class ContactInboxQuery
{
    private const TZ = 'America/Los_Angeles';

    /** @return Builder<ContactUs> */
    public function build(string $userType = 'all', ?string $from = null, ?string $to = null, string $search = ''): Builder
    {
        $q = ContactUs::query();
        if ($userType !== 'all') {
            $q->where('eUserType', ContactUserType::fromApi($userType)->value);
        }
        if ($from) {
            $q->where('created_at', '>=', Carbon::parse($from, self::TZ)->startOfDay());
        }
        if ($to) {
            $q->where('created_at', '<', Carbon::parse($to, self::TZ)->addDay()->startOfDay());
        }
        $search = trim($search);
        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $digits = preg_replace('/\D/', '', $search);
            $q->where(fn (Builder $w) => $w->where('vFullName', 'like', $term)
                ->orWhere('vEmail', 'like', $term)
                ->orWhere('tMessage', 'like', $term)
                ->orWhere('vPhone', 'like', $digits !== '' ? '%'.$digits.'%' : $term));
        }

        return $q;
    }

    /** @return array{all: int, CUSTOMER: int, ARTIST: int} */
    public function counts(): array
    {
        $by = ContactUs::query()->selectRaw('eUserType, count(*) as c')->groupBy('eUserType')->pluck('c', 'eUserType');
        $customer = (int) ($by[ContactUserType::Customer->value] ?? 0);
        $artist = (int) ($by[ContactUserType::Artist->value] ?? 0);

        return ['all' => $customer + $artist, 'CUSTOMER' => $customer, 'ARTIST' => $artist];
    }
}
