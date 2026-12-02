<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Auth;

use App\Domain\Auth\Actions\AcceptPasswordInvite;
use App\Domain\Auth\Services\PasswordInvites;
use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Auth\SetPasswordRequest;
use Illuminate\Http\JsonResponse;

/** /set-password/{token}: who the link is for, and saving the password. */
final class InviteController extends Controller
{
    public function show(string $token, PasswordInvites $invites): JsonResponse
    {
        ['invite' => $invite, 'user' => $user] = $invites->findValid($token);

        return response()->json(['name' => $user->name, 'email' => $user->email, 'role' => strtoupper((string) $user->type), 'expiresAt' => $invite->expires_at->format('Y-m-d\TH:i:s')]);
    }

    public function store(SetPasswordRequest $request, string $token, AcceptPasswordInvite $accept): JsonResponse
    {
        $user = $accept->handle($token, (string) $request->input('password'));

        return response()->json(['ok' => true, 'message' => 'Password set. You can sign in now.', 'loginUrl' => "/login?role={$user->type}", 'email' => $user->email]);
    }
}
