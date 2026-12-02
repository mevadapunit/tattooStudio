<?php

declare(strict_types=1);

namespace App\Models\Spa\Site;

use Illuminate\Database\Eloquent\Model;

/** Snapshot of a page taken before each save (the last 30 per page are kept). */
final class SitePageRevision extends Model
{
    protected $table = 'site_page_revisions';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected $casts = ['data' => 'array'];
}
