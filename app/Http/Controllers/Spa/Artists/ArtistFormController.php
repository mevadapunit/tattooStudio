<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\People\Actions\CreateArtist;
use App\Domain\People\Enums\ActivityAction;
use App\Domain\People\Exceptions\ExpiryDateUnreadable;
use App\Domain\People\Queries\ReferralForEmail;
use App\Domain\People\Services\AccountAvailability;
use App\Domain\People\Services\ActivityLog;
use App\Domain\People\Services\ArtistFileStore;
use App\Domain\People\Services\ArtistProfileWriter;
use App\Domain\People\Services\ExpiryDateReader;
use App\Domain\People\Services\StudioAdminPassword;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\ArtistFileRequest;
use App\Http\Requests\Spa\People\ArtistFormToolsRequest;
use App\Http\Requests\Spa\People\ShowArtistFormRequest;
use App\Http\Requests\Spa\People\StoreArtistRequest;
use App\Http\Requests\Spa\People\StudioPasswordRequest;
use App\Http\Requests\Spa\People\UpdateArtistRequest;
use App\Http\Resources\Spa\People\ArtistFormResource;
use App\Models\ArtistAccountRequest;
use App\Models\Style;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * The artist profile form (tattoome-next components/people/artist-form): Admin / Sales create and
 * edit, plus the file, Studio Admin and helper endpoints the artist's own Shop profile shares.
 */
final class ArtistFormController extends SpaController
{
    /** Styles, AI / maps config and (admin, ?request=) the artist request being onboarded. */
    public function options(ArtistFormToolsRequest $request, ExpiryDateReader $reader): JsonResponse
    {
        $onboarding = $this->role() === 'ADMIN' && $request->integer('request') > 0
            ? ArtistAccountRequest::query()->find($request->integer('request'))
            : null;

        return response()->json([
            'styles' => Style::query()->orderBy('id')->get(['id', 'title'])->map(fn (Style $s): array => ['id' => (int) $s->id, 'title' => trim((string) $s->title)])->values(),
            'aiDateExtraction' => $reader->enabled(),
            'mapsKey' => config('services.google.maps_key') ?: null,
            'me' => ['email' => $this->user()?->email, 'role' => $this->role()],
            'request' => $onboarding ? [
                'id' => $onboarding->id,
                'name' => trim($onboarding->first_name.' '.$onboarding->last_name),
                'username' => (string) $onboarding->username,
                'email' => (string) $onboarding->email,
                'phone' => (string) $onboarding->phone,
                'instagram' => $onboarding->instagram,
                'shopAddress' => $onboarding->shop_address,
            ] : null,
        ]);
    }

    public function show(ShowArtistFormRequest $request): ArtistFormResource
    {
        return new ArtistFormResource($request->artist());
    }

    public function store(StoreArtistRequest $request, CreateArtist $create, ActivityLog $activity): JsonResponse
    {
        /** @var User $creator */
        $creator = $this->user();
        $result = $create->handle($request->data(), $creator, $this->role() === 'SALES');
        $activity->record(ActivityAction::ArtistCreate, ActivityLog::ARTIST, (int) $result['artist']->id, ['referralLinked' => $result['referralLinked']]);

        return response()->json([
            'id' => $result['artist']->id,
            'message' => $result['referralLinked'] ? 'New artist added and linked to their referral.' : 'New artist added successfully.',
            'referralLinked' => $result['referralLinked'],
        ], 201);
    }

    public function update(UpdateArtistRequest $request, ArtistProfileWriter $writer, ActivityLog $activity): JsonResponse
    {
        $writer->save($request->artist(), $request->data());
        $activity->record(ActivityAction::ArtistUpdate, ActivityLog::ARTIST, (int) $request->artist()->id);

        return $this->ok(['message' => 'Artist information updated successfully.']);
    }

    public function uploadFile(ArtistFileRequest $request, ArtistFileStore $files): JsonResponse
    {
        $expires = $request->validated('expiresOn');

        return response()->json($files->store($request->artist(), $request->kind(), $request->file('file'), is_string($expires) && $expires !== '' ? $expires : null));
    }

    public function removeFile(ArtistFileRequest $request, ArtistFileStore $files): JsonResponse
    {
        return response()->json($files->remove($request->artist(), $request->kind()));
    }

    public function studioPassword(StudioPasswordRequest $request, StudioAdminPassword $studio): JsonResponse
    {
        return response()->json($studio->set($request->artist(), $request->password()));
    }

    /** Live email / username check while typing (create forms). */
    public function availability(ArtistFormToolsRequest $request, AccountAvailability $availability): JsonResponse
    {
        return response()->json($availability->check(
            $request->filled('email') ? (string) $request->query('email') : null,
            $request->filled('username') ? (string) $request->query('username') : null,
            $request->integer('excludeId') ?: null,
        ));
    }

    /** Prefill the create form from an open referral (Confirmed first, then Pending). */
    public function referralLookup(ArtistFormToolsRequest $request, ReferralForEmail $referrals): JsonResponse
    {
        $email = strtolower(trim((string) $request->query('email')));
        $referral = filter_var($email, FILTER_VALIDATE_EMAIL) ? $referrals->find($email) : null;
        if ($referral === null) {
            return response()->json(['found' => false]);
        }
        $referrer = User::query()->find($referral->artist_id);

        return response()->json(['found' => true, 'referral' => [
            'id' => $referral->id,
            'name' => trim($referral->referred_firstname.' '.($referral->referred_lastname ?? '')),
            'phone' => $referral->referred_phone,
            'instagram' => (string) $referral->referred_instagram_id,
            'status' => $referral->status,
            'referredBy' => $referrer?->name ?? 'N/A',
            'referredByEmail' => $referrer?->email,
        ]]);
    }

    /** Read a BBP certificate's / license's expiry date (AI, else text recognition). */
    public function extractDate(ArtistFormToolsRequest $request, ExpiryDateReader $reader): JsonResponse
    {
        try {
            return response()->json($reader->read($request->file('file'), (string) $request->input('kind')));
        } catch (ExpiryDateUnreadable $e) {
            $this->fail(422, 'BAD_REQUEST', $e->getMessage());
        }
    }
}
