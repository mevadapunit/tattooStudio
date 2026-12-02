<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\Billing\Services\TableExport;
use App\Domain\People\Exceptions\PeopleFailure;
use App\Domain\People\Queries\ArtistDetailQuery;
use App\Domain\People\Queries\ArtistDirectory;
use App\Domain\People\Queries\ArtistListExport;
use App\Domain\People\Services\ArtistAccounts;
use App\Domain\People\Services\Impersonation;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Artists\ArtistAccessRequest;
use App\Http\Requests\Spa\People\Artists\ArtistDeleteRequest;
use App\Http\Requests\Spa\People\Artists\ArtistIndexRequest;
use App\Http\Requests\Spa\People\Artists\ArtistMetaRequest;
use App\Http\Requests\Spa\People\Artists\ArtistPasswordRequest;
use App\Http\Resources\Spa\People\Artists\ArtistDetailResource;
use App\Http\Resources\Spa\People\Artists\ArtistRowResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin › Artists and Sales › My artists (App\Http\Controllers\Admin\Artist\ArtistController:
 * index/create/store/show/edit/update/destroy, update-password, hold, check email/username,
 * extract certificate date) plus "Sign in as" (Admin\Dashboard\DashboardController::impersonateartist).
 *
 * SALES only ever see and act on the artists they created (users.created_by); the Blade routes
 * took any (encrypted or plain) id.
 */
final class ArtistController extends SpaController
{
    // ───────────────────────────── List ─────────────────────────────

    /** List sort keys (?sort=-createdAt). */
    private const LIST_SORT = ['createdAt' => 'users.created_at', 'name' => 'users.name', 'email' => 'users.email', 'username' => 'users.username'];

    /** GET /artists?q=&status=all|active|hold|unverified|blocked (+ tab counts). */
    public function index(ArtistIndexRequest $request, ArtistDirectory $directory): JsonResponse
    {
        $query = $directory->search($request->search(), $request->status())->with(['subscription', 'createdBy']);
        $page = $this->paginate($query, $request, self::LIST_SORT, fn (User $u): array => (new ArtistRowResource($u))->resolve($request), '-createdAt');

        return response()->json($page + ['counts' => $directory->counts()]);
    }

    /** GET /artists/counts */
    public function counts(ArtistIndexRequest $request, ArtistDirectory $directory): JsonResponse
    {
        return response()->json($directory->counts());
    }

    /** GET /artists/export?format=preview|xlsx|csv|pdf&columns=&q=&status= */
    public function export(ArtistIndexRequest $request, ArtistListExport $export, TableExport $table): Response
    {
        return $table->send($export->spec($request->search(), $request->status()), $request->exportFormat(), $request->columns());
    }

    // ───────────────────────────── Detail ─────────────────────────────

    public function show(ArtistAccessRequest $request, ArtistDirectory $directory, ArtistDetailQuery $detail, string $id): JsonResponse
    {
        $artist = $this->visibleArtist($directory, $id);
        $artist->load(['artistData', 'timeData', 'createdBy']);

        return response()->json((new ArtistDetailResource($artist, $detail->extras($artist)))->resolve($request));
    }

    // ───────────────────────────── Actions ─────────────────────────────

    public function updatePassword(ArtistPasswordRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        $accounts->changePassword($this->visibleArtist($directory, $id), (string) $request->validated('password'));

        return $this->ok(['message' => 'Password updated. The artist has been signed out everywhere.']);
    }

    public function hold(ArtistAccessRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        $hold = $accounts->toggleHold($this->visibleArtist($directory, $id));

        return $this->ok(['accountHold' => $hold, 'message' => $hold ? 'Account is now on hold.' : 'Account hold has been released.']);
    }

    public function destroy(ArtistDeleteRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        $accounts->delete($this->visibleArtist($directory, $id));

        return $this->ok(['message' => 'Artist deleted.']);
    }

    /** POST /artists/{id}/invite: email a fresh set-password link. */
    public function invite(ArtistAccessRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        $artist = $this->visibleArtist($directory, $id);
        $accounts->sendInvite($artist);

        return $this->ok(['message' => "Set-password link sent to {$artist->email}."]);
    }

    /** GET /artists/{id}/meta: Meta credentials, secrets masked. */
    public function meta(ArtistAccessRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        return response()->json($accounts->meta($this->visibleArtist($directory, $id)));
    }

    public function updateMeta(ArtistMetaRequest $request, ArtistDirectory $directory, ArtistAccounts $accounts, string $id): JsonResponse
    {
        $accounts->updateMeta($this->visibleArtist($directory, $id), $request->credentials());

        return $this->ok(['message' => 'Social media credentials updated successfully.']);
    }

    /** "Sign in as": audited; "Back to my account" is POST /people/revert (ImpersonationController). */
    public function impersonate(ArtistAccessRequest $request, ArtistDirectory $directory, Impersonation $impersonation, string $id): JsonResponse
    {
        return $this->ok(['redirect' => $impersonation->start($this->visibleArtist($directory, $id))]);
    }

    /** Artist by id (or the Blade app's encrypted id) within the caller's scope; 404 otherwise. */
    private function visibleArtist(ArtistDirectory $directory, string $id): User
    {
        $resolved = ctype_digit($id) ? (int) $id : null;
        if ($resolved === null) {
            try {
                $resolved = (int) decrypt($id);
            } catch (\Throwable) {
                $resolved = 0;
            }
        }

        return $directory->find($resolved) ?? throw PeopleFailure::notFound('Artist');
    }
}
