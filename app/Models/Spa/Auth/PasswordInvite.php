<?php

declare(strict_types=1);

namespace App\Models\Spa\Auth;

use Illuminate\Database\Eloquent\Model;

/** A set-password link (hash only). */
final class PasswordInvite extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'password_invites';

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];
}
