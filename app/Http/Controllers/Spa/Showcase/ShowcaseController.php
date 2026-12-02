<?php

namespace App\Http\Controllers\Spa\Showcase;

use App\Http\Controllers\Spa\SpaController;
use App\Models\Placement;
use App\Models\Style;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\User;
use App\Services\LimitedPlanService;
use App\Spa\SpaSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Shared helpers for the showcase module (artworks, banners, carousel, Meta settings), plus the
 * pickers the forms need: styles / subjects / placements, the artists a manager may upload for,
 * and the customers an artwork can be linked to.
 */
class ShowcaseController extends SpaController
{
    public const PLAN_MESSAGE = 'This feature is not accessible in your current plan. If you want to use it, please upgrade your subscription plan.';

    /** GET /showcase/options: lookups for filters and forms. */
    public function options(): JsonResponse
    {
        $out = [
            'styles' => Style::orderBy('id')->get(['id', 'title']),
            'subjects' => Subject::orderBy('id')->get(['id', 'title']),
            'placements' => Placement::orderBy('id')->get(['id', 'title']),
            'artists' => [],
        ];

        if (in_array($this->role(), ['ADMIN', 'SALES'], true)) {
            // Same lists as the Blade create forms (ArtistRepository::getAllArtistss): admin every artist
            // but the system account, sales the artists they created.
            $out['artists'] = User::where('type', 'artist')->whereNotIn('id', [1])
                ->when($this->role() === 'SALES', fn ($q) => $q->where('created_by', $this->user()->id))
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'zipcode', 'country', 'profile_image'])
                ->map(fn (User $u) => $this->artistBrief($u) + ['zipcode' => $u->zipcode, 'country' => $u->country]);
        }

        return response()->json($out);
    }

    /**
     * GET /showcase/customers?q=&artistId=: customers an artwork may be linked to, scoped like the
     * Blade artwork form (admin all, sales theirs + their artists', artist the ones they converted).
     */
    public function customers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));

        $query = $this->customerQuery()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('users.name', 'like', "%{$q}%")->orWhere('users.email', 'like', "%{$q}%")))
            ->when($ids, fn ($w) => $w->whereIn('users.id', $ids))
            ->orderBy('users.name')
            ->limit(50);

        return response()->json(['data' => $query->get(['users.id', 'users.name', 'users.email', 'users.profile_image'])->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'avatarUrl' => SpaSession::avatarUrl($u),
        ])->values()]);
    }

    /** Customers the current user may attach to an artwork. */
    protected function customerQuery()
    {
        $query = User::query()->where('users.type', 'Customer');
        if ($this->role() === 'SALES') {
            $salesId = $this->user()->id;
            $query->where(fn ($w) => $w->where('users.created_by', $salesId)
                ->orWhereIn('users.created_by', fn ($s) => $s->select('id')->from('users')->where('created_by', $salesId)));
        } elseif ($this->role() === 'ARTIST') {
            $query->join('customer_conversions', 'users.id', '=', 'customer_conversions.user_id')
                ->where('customer_conversions.artist_id', $this->user()->id)
                ->distinct();
        }
        return $query;
    }

    /**
     * SpaController::fail() imports Symfony\…\HttpResponseException, which doesn't exist (500 instead of
     * the JSON error). Same behaviour with Laravel's class until the base is fixed.
     */
    protected function fail(int $status, string $code, string $message, array $meta = []): never
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(\App\Http\Middleware\SpaAuthenticate::error($status, $code, $message, $meta));
    }

    protected function artistBrief(?User $u): ?array
    {
        if (!$u) {
            return null;
        }
        return ['id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'avatarUrl' => SpaSession::avatarUrl($u)];
    }

    /** Public URL of an uploaded image under public/storage/<folder>, or null when the file is gone (as the Blade lists). */
    protected function imageUrl(string $folder, ?string $file): ?string
    {
        if (!$file) {
            return null;
        }
        $path = "storage/{$folder}/{$file}";
        return File::exists(public_path($path)) ? $this->fileUrl($path) : null;
    }

    /**
     * The artist a new row belongs to: the artist themself, or `artistId` (required) for admin / sales,
     * limited to the artists they may manage.
     */
    protected function targetArtistId(Request $request, string $field = 'artistId'): int
    {
        if ($this->role() === 'ARTIST') {
            return (int) $this->user()->id;
        }
        $request->validate([$field => 'required|integer|exists:users,id'], [], [$field => 'artist']);
        $id = (int) $request->input($field);
        if (!User::where('id', $id)->where('type', 'artist')->exists() || !$this->canSeeArtist($id)) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => 'Choose one of your artists.']);
        }
        return $id;
    }

    /**
     * Same rule as the Blade `restrict.limited.tier` middleware: an artist on the Limited Access tier
     * (and no active paid plan) can't use banners, carousel or Meta. Admin / sales signed in as the
     * artist (impersonation) are let through, like the middleware.
     */
    protected function isPlanLimited(): bool
    {
        if ($this->role() !== 'ARTIST' || session()->has('admin_id') || session()->has('sales_id')) {
            return false;
        }
        $artistId = (int) $this->user()->id;
        $limited = Subscription::where('user_id', $artistId)
            ->where('subscription_id', 4)
            ->where('is_plan_active', 1)
            ->where('tier_state', 'tier_l')
            ->exists();

        return $limited && !app(LimitedPlanService::class)->activePaidSubscription($artistId);
    }

    protected function ensurePlan(): void
    {
        if ($this->isPlanLimited()) {
            $this->fail(403, 'PLAN_RESTRICTED', self::PLAN_MESSAGE);
        }
    }
}
