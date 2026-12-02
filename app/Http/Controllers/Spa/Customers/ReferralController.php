<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customers;

use App\Domain\People\Exceptions\CustomersFailure;
use App\Domain\People\Queries\ReferralQuery;
use App\Domain\People\Services\Referrals;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Customers\ReferralFormRequest;
use App\Http\Requests\Spa\People\Customers\ReferralListRequest;
use App\Http\Resources\Spa\People\Customers\ReferralResource;
use App\Models\Referral;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Studio › Referrals (artists): refer artists, track status and the $25 credit, resend, edit,
 * delete, and answer referrals other artists sent to my email (Incoming requests).
 */
final class ReferralController extends SpaController
{
    public function __construct(private readonly ReferralQuery $referrals, private readonly Referrals $service) {}

    /** GET /referrals */
    public function index(ReferralListRequest $request): JsonResponse
    {
        $query = $this->referrals->filtered($this->referrals->forArtist((int) $this->user()->id), $request->filters());

        return response()->json($this->paginate($query, $request, ReferralQuery::SORT, fn (Referral $r): array => (new ReferralResource($r))->resolve($request), '-createdAt'));
    }

    /** GET /referrals/stats */
    public function stats(): JsonResponse
    {
        $this->allow('viewAny', Referral::class);

        return response()->json($this->referrals->artistStats((int) $this->user()->id, (string) $this->user()->email));
    }

    /** POST /referrals */
    public function store(ReferralFormRequest $request): JsonResponse
    {
        $data = $request->data();
        $referral = $this->service->create($request->actor(), $data);

        return $this->ok(['id' => (int) $referral->id, 'message' => "Referral added! We emailed {$data->firstName} an invitation."]);
    }

    /** PUT /referrals/{id} */
    public function update(ReferralFormRequest $request, int $id): JsonResponse
    {
        $this->service->update($this->own($id, 'update'), $request->data());

        return $this->ok(['message' => 'Referral updated successfully!']);
    }

    /** POST /referrals/{id}/resend */
    public function resend(int $id): JsonResponse
    {
        $this->service->resend($this->own($id, 'update'));

        return $this->ok(['message' => 'Reminder sent.']);
    }

    /** DELETE /referrals/{id} */
    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($this->own($id, 'delete'));

        return $this->ok(['message' => 'Referral deleted successfully!']);
    }

    /** GET /referrals/incoming */
    public function incoming(Request $request): JsonResponse
    {
        $this->allow('viewAny', Referral::class);
        $rows = $this->referrals->incoming((string) $this->user()->email, (int) $this->user()->id)
            ->with(['artist:id,name', 'artist.artistData:id,artist_id,shop_name'])
            ->orderByDesc('created_at')->limit(100)->get();

        return response()->json($rows->map(fn (Referral $r): array => ReferralResource::incoming($r)->resolve($request))->values());
    }

    /** POST /referrals/incoming/{id}/accept */
    public function accept(int $id): JsonResponse
    {
        $this->service->acceptIncoming($this->incomingRow($id), $this->user());

        return $this->ok(['message' => 'Referral accepted successfully!']);
    }

    /** POST /referrals/incoming/{id}/reject */
    public function reject(int $id): JsonResponse
    {
        $this->service->reject($this->incomingRow($id), $this->user());

        return $this->ok(['message' => 'Referral rejected.']);
    }

    private function own(int $id, string $ability): Referral
    {
        $this->allow('viewAny', Referral::class);
        $referral = Referral::query()->find($id);
        if (! $referral || Gate::forUser($this->user())->denies($ability, $referral)) {
            throw CustomersFailure::notFound('Referral');
        }

        return $referral;
    }

    private function incomingRow(int $id): Referral
    {
        $this->allow('viewAny', Referral::class);
        $referral = Referral::query()->find($id);
        if (! $referral || Gate::forUser($this->user())->denies('answer', $referral)) {
            throw CustomersFailure::notFound('Referral');
        }

        return $referral;
    }

    private function allow(string $ability, mixed $arguments): void
    {
        Gate::forUser($this->user())->authorize($ability, $arguments);
    }
}
