<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Artists;

use App\Domain\People\Queries\SalesDirectory;
use App\Domain\People\Services\Impersonation;
use App\Domain\People\Services\SalesTeam;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Artists\SalesAccessRequest;
use App\Http\Requests\Spa\People\Artists\SalesAvatarRequest;
use App\Http\Requests\Spa\People\Artists\SalesDeleteRequest;
use App\Http\Requests\Spa\People\Artists\SalesStoreRequest;
use App\Http\Requests\Spa\People\Artists\SalesUpdateRequest;
use App\Http\Resources\Spa\People\Artists\ArtistRowResource;
use App\Http\Resources\Spa\People\Artists\SalesRowResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin › Sales team (tattoome-next /admin/sales): list, detail, create, edit, photo, invite, delete, sign in as. */
final class SalesController extends SpaController
{
    private const SORT = ['createdAt' => 'users.created_at', 'name' => 'users.name', 'email' => 'users.email'];

    public function __construct(private readonly SalesTeam $team, private readonly SalesDirectory $directory) {}

    public function index(SalesAccessRequest $request): JsonResponse
    {
        $page = $this->paginate($this->directory->search($request->query('q')), $request, self::SORT, null, '-createdAt');
        $rows = collect($page['data']);
        ['logins' => $logins, 'invites' => $invites] = $this->directory->signals($rows);
        $page['data'] = $rows->map(fn (User $s): array => $this->row($request, $s, $logins->get($s->id), $invites->contains($s->email)))->values();

        return response()->json($page);
    }

    /** Light list for the "reassign to" picker. */
    public function options(SalesAccessRequest $request): JsonResponse
    {
        return response()->json($this->directory->options()->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values());
    }

    public function show(SalesAccessRequest $request, string $id): JsonResponse
    {
        $sales = $this->team->find((int) $id);
        ['logins' => $logins, 'invites' => $invites] = $this->directory->signals(collect([$sales]));
        $stats = $this->directory->stats($sales);
        $sales->setAttribute('artists_count', $stats['artists']);

        return response()->json($this->row($request, $sales, $logins->get($sales->id), $invites->contains($sales->email)) + [
            'stats' => $stats,
            'artists' => $this->directory->artists($sales)->map(fn (User $a): array => (new ArtistRowResource($a))->resolve($request))->values(),
        ]);
    }

    public function store(SalesStoreRequest $request): JsonResponse
    {
        ['user' => $user, 'invited' => $invited] = $this->team->create($request->data());

        return response()->json([
            'ok' => true,
            'id' => $user->id,
            'message' => $invited ? 'Sales user created. We emailed them a link to set their password.' : 'Sales user created.',
        ], 201);
    }

    public function update(SalesUpdateRequest $request, string $id): JsonResponse
    {
        $passwordChanged = $this->team->update($this->team->find((int) $id), $request->data());

        return $this->ok(['message' => $passwordChanged ? 'Sales user updated. Their password was changed and they were signed out.' : 'Sales user updated.']);
    }

    public function avatar(SalesAvatarRequest $request, string $id): JsonResponse
    {
        return response()->json(['url' => $this->team->setAvatar($this->team->find((int) $id), $request->file('file'))]);
    }

    public function removeAvatar(SalesAccessRequest $request, string $id): JsonResponse
    {
        $this->team->removeAvatar($this->team->find((int) $id));

        return $this->ok();
    }

    public function invite(SalesAccessRequest $request, string $id): JsonResponse
    {
        $sales = $this->team->find((int) $id);
        $this->team->sendInvite($sales);

        return $this->ok(['message' => "Set-password link sent to {$sales->email}."]);
    }

    public function destroy(SalesDeleteRequest $request, string $id): JsonResponse
    {
        $sales = $this->team->find((int) $id);
        ['artists' => $n, 'target' => $target] = $this->team->delete($sales, $request->targetId());
        $plural = $n === 1 ? '' : 's';

        return $this->ok(['message' => $target ? "{$sales->name} deleted. {$n} artist{$plural} moved to {$target->name}." : "{$sales->name} deleted. Their artists are now managed by admins."]);
    }

    /** "Login as sales": audited; "Back to my account" is POST /people/revert. */
    public function impersonate(SalesAccessRequest $request, Impersonation $impersonation, string $id): JsonResponse
    {
        return $this->ok(['redirect' => $impersonation->start($this->team->find((int) $id))]);
    }

    /** @return array<string, mixed> */
    private function row(Request $request, User $sales, ?string $lastLogin, bool $invite): array
    {
        return (new SalesRowResource($sales, $lastLogin, $invite))->resolve($request);
    }
}
