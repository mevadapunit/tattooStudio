<?php

declare(strict_types=1);

namespace App\Models\Spa\Site;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Old address of a page whose path changed: redirects to the page's current path. */
final class SitePageRedirect extends Model
{
    protected $table = 'site_page_redirects';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    public function page(): BelongsTo
    {
        return $this->belongsTo(SitePage::class, 'page_id');
    }
}
