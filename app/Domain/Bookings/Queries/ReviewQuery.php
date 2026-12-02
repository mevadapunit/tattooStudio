<?php

declare(strict_types=1);

namespace App\Domain\Bookings\Queries;

use App\Domain\Bookings\DTOs\ReviewFilters;
use App\Domain\Bookings\Enums\ReviewStatus;
use App\Domain\Spa\Enums\PanelRole;
use App\Models\Spa\Reviews\CustomerReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Reviews the viewer may see (artist: own; admin: all or the picked artists), filtered. */
final class ReviewQuery
{
    private const TZ = 'America/Los_Angeles';

    /** @return Builder<CustomerReview> */
    public function build(User $viewer, PanelRole $role, ReviewFilters $f, bool $withStatus = true): Builder
    {
        $q = CustomerReview::query()->with(['artist:id,name', 'appointment:id,appointment_identifier']);
        if ($role === PanelRole::Artist) {
            $q->where('artist_id', $viewer->id);
        } elseif ($f->artistIds !== []) {
            $q->whereIn('artist_id', $f->artistIds);
        }
        if ($f->reviewId) {
            $q->whereKey($f->reviewId);
        }
        if ($withStatus && ($status = ReviewStatus::tryFrom($f->status))) {
            $q->withStatus($status);
        }
        if ($f->from) {
            $q->where('requested_at', '>=', Carbon::parse($f->from, self::TZ)->startOfDay());
        }
        if ($f->to) {
            $q->where('requested_at', '<', Carbon::parse($f->to, self::TZ)->addDay()->startOfDay());
        }
        if ($f->search !== '') {
            $term = '%'.addcslashes(ltrim($f->search, '#'), '%_\\').'%';
            $q->where(fn (Builder $w) => $w->where('customer_name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('design_name', 'like', $term)
                ->orWhere('comment', 'like', $term)
                ->orWhereHas('appointment', fn (Builder $a) => $a->where('appointment_identifier', 'like', $term)));
        }

        return $q;
    }

    /**
     * Tiles + tab counts for the same filters (status aside).
     *
     * @return array{average: ?float, reviewed: int, emailed: int, responseRate: ?int, counts: array<string, int>}
     */
    public function summary(User $viewer, PanelRole $role, ReviewFilters $f): array
    {
        $now = now();
        $base = fn () => $this->build($viewer, $role, $f, false);
        $counts = ['all' => $base()->count()];
        foreach (ReviewStatus::cases() as $s) {
            $counts[$s->value] = $base()->withStatus($s, $now)->count();
        }
        $avg = $base()->whereNotNull('submitted_at')->avg('rating');
        $emailed = $counts['all'] - $counts['no_email'];

        return [
            'average' => $avg !== null ? round((float) $avg, 1) : null,
            'reviewed' => $counts['reviewed'],
            'emailed' => $emailed,
            'responseRate' => $emailed ? (int) round($counts['reviewed'] / $emailed * 100) : null,
            'counts' => $counts,
        ];
    }
}
