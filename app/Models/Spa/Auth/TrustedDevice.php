<?php

declare(strict_types=1);

namespace App\Models\Spa\Auth;

use Illuminate\Database\Eloquent\Model;

/** A browser that passed two-step login with "Remember me for 30 days" ticked. */
final class TrustedDevice extends Model
{
    protected $table = 'trusted_devices';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime', 'expires_at' => 'datetime'];
}
