<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customers;

use App\Domain\People\Actions\UpdateClientNote;
use App\Domain\People\Exceptions\CustomersFailure;
use App\Domain\People\Queries\CustomerQuery;
use App\Domain\People\Services\ClientProfile;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Customers\ClientNoteRequest;
use App\Http\Requests\Spa\People\Customers\StudioCustomerListRequest;
use App\Http\Resources\Spa\People\Customers\StudioCustomerRowResource;
use App\Models\User;
use App\Spa\SpaSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Studio › Customers (/studio/customers) and the client profile (/studio/customers/{id}) for
 * artists and sales, plus the scoped customer search used by booking forms (front desk too).
 * Customers outside the viewer's artists are a 404.
 */
final class StudioCustomerController extends SpaController
{
    private const SORT = ['name' => 'users.name', 'createdAt' => 'users.created_at', 'convertedDate' => 'users.coverted_date', 'id' => 'users.id'];

    public function __construct(private readonly CustomerQuery $customers) {}

    /** GET /customers */
    public function index(StudioCustomerListRequest $request): JsonResponse
    {
        $ids = $this->artistIds($request);
        $scope = $request->convertedOnly()
            ? $this->customers->convertedScope($this->user(), $this->panelRole(), $ids)
            : $this->customers->studioScope($this->user(), $this->panelRole(), $ids);
        $this->customers->search($scope, $request->query('q'));
        if ($request->walkIn() !== null) {
            $scope->whereRaw(($request->walkIn() ? '' : 'NOT ').CustomerQuery::WALK_IN_SQL);
        }

        $appointments = fn () => DB::table('appointments')->whereColumn('appointments.user_id', 'users.id')
            ->when($ids !== null, fn ($q) => $q->whereIn('appointments.artist_id', $ids->all() ?: [0]));
        $scope->leftJoin('users as creator', 'creator.id', '=', 'users.created_by')
            ->select('users.*', 'creator.name as creator_name')
            ->selectSub($appointments()->selectRaw('COUNT(*)'), 'visits')
            ->selectSub($appointments()->selectRaw('MAX(start_datetime)'), 'last_appointment_at')
            ->selectSub(DB::table('customer_conversions')->whereColumn('customer_conversions.user_id', 'users.id')
                ->when($ids !== null, fn ($q) => $q->whereIn('artist_id', $ids->all() ?: [0]))->selectRaw('MIN(created_at)'), 'first_conversion_at');

        $page = $this->paginate($scope, $request, self::SORT, fn (User $u): array => (new StudioCustomerRowResource($u))->resolve($request), '-id');
        $multiArtist = $this->panelRole() !== PanelRole::Artist;

        return response()->json($page + ['artists' => $multiArtist ? $this->customers->artistOptions($this->scopedArtistIds()) : []]);
    }

    /** GET /customers/{id}?artistId= */
    public function show(StudioCustomerListRequest $request, int $id, ClientProfile $profile): JsonResponse
    {
        $ids = $this->artistIds($request);

        return response()->json($profile->for($this->find($id, $ids), $ids));
    }

    /** GET /customers/{id}/artworks?page=&artistId= */
    public function artworks(StudioCustomerListRequest $request, int $id, ClientProfile $profile): JsonResponse
    {
        $ids = $this->artistIds($request);

        return response()->json($profile->artworkPage($this->find($id, $ids), $ids, max(1, $request->integer('page', 1))));
    }

    /** PUT /customers/{id}/note */
    public function note(ClientNoteRequest $request, int $id, UpdateClientNote $update): JsonResponse
    {
        $update->handle($this->find($id, $this->scopedArtistIds()), $request->note());

        return $this->ok(['message' => 'Note updated successfully.']);
    }

    /** GET /customers/search?q= (appointment forms; front desk allowed). */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $query = $this->customers->studioScope($this->user(), $this->panelRole(), $this->scopedArtistIds($request));
        $rows = $this->customers->search($query, $q === '' ? null : $q)->orderBy('users.name')->limit(20)->get();

        return response()->json(['data' => $rows->map(fn (User $u): array => [
            'id' => (int) $u->id,
            'name' => (string) $u->name,
            'email' => (string) $u->email,
            'phone' => $u->phone ?: null,
            'avatarUrl' => SpaSession::avatarUrl($u),
            'isWalkIn' => (string) $u->walkin === '1' || $u->from_type === CustomerQuery::WALK_IN_FROM_TYPE,
        ])->values()]);
    }

    /** @return Collection<int, int>|null the viewer's artists, narrowed by the ?artistId= filter */
    private function artistIds(StudioCustomerListRequest $request): ?Collection
    {
        $ids = $this->scopedArtistIds();
        $picked = $request->artistFilter();
        if ($picked === []) {
            return $ids;
        }

        return $ids === null ? collect($picked) : $ids->intersect($picked)->values();
    }

    /** @param Collection<int, int>|null $ids */
    private function find(int $id, ?Collection $ids): User
    {
        return $this->customers->studioScope($this->user(), $this->panelRole(), $ids)->whereKey($id)->first()
            ?? throw CustomersFailure::notFound('This customer');
    }

    private function panelRole(): PanelRole
    {
        return PanelRole::from((string) $this->role());
    }
}
