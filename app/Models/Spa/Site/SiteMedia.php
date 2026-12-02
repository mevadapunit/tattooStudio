<?php

declare(strict_types=1);

namespace App\Models\Spa\Site;

use Illuminate\Database\Eloquent\Model;

/** Images and videos uploaded in the page editor (the media library). */
final class SiteMedia extends Model
{
    protected $table = 'site_media';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;
}
