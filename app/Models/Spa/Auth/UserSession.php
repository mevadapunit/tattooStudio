<?php

declare(strict_types=1);

namespace App\Models\Spa\Auth;

use Illuminate\Database\Eloquent\Model;

/** One signed-in browser (Settings › Where you're signed in). See App\Domain\Auth\Services\SessionRegistry. */
final class UserSession extends Model
{
    protected $table = 'user_sessions';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'remembered' => 'boolean',
        'login_as' => 'boolean',
        'studio_admin' => 'boolean',
        'created_at' => 'datetime',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];
}
