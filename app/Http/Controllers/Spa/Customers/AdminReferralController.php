<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customers;

use App\Domain\People\Queries\ReferralQuery;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Customers\ReferralListRequest;
use App\Http\Resources\Spa\People\Customers\ReferralResource;
use App\Models\Referral;
use Illuminate\Http\JsonResponse;

/** Admin › Referrals: every artist-to-artist referral, its status and the credit it earned. */
final class AdminReferralController extends SpaController
{
    public function __construct(private readonly ReferralQuery $referrals) {}

    /** GET /admin/referrals */
    public function index(ReferralListRequest $request): JsonResponse
    {
        $query = $this->referrals->filtered(Referral::query()->with(['artist:id,name,email', 'referredUser:id,name']), $request->filters());

        return response()->json($this->paginate($query, $request, ReferralQuery::SORT, fn (Referral $r): array => ReferralResource::admin($r)->resolve($request), '-createdAt'));
    }

    /** GET /admin/referrals/counts */
    public function counts(ReferralListRequest $request): JsonResponse
    {
        return response()->json($this->referrals->counts(Referral::query()));
    }
}
