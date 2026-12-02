<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in user (AuthUserPresenter's array) as `{ user: … }`, the shape /me and every sign-in
 * answer with (`user` is null for guests). Extra top-level keys can be added with `additional()`.
 */
final class AuthUserResource extends JsonResource
{
    public static $wrap = 'user';

    /** @param array<string, mixed>|null $resource */
    public function __construct(?array $resource)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed>|null */
    public function toArray(Request $request): ?array
    {
        return $this->resource;
    }

    public function toResponse($request)
    {
        // A guest is `{ user: null }`, not `{ user: [] }`.
        return $this->resource === null
            ? response()->json(['user' => null] + $this->additional)
            : parent::toResponse($request);
    }
}
