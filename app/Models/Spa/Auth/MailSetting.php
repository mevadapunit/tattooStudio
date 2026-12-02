<?php

declare(strict_types=1);

namespace App\Models\Spa\Auth;

use Illuminate\Database\Eloquent\Model;

/** Admin › Settings › Email (SMTP): a single row. See App\Domain\Auth\Services\MailSettingsService. */
final class MailSetting extends Model
{
    protected $table = 'spa_mail_settings';

    protected $guarded = [];

    protected $casts = ['enabled' => 'boolean', 'secure' => 'boolean', 'port' => 'integer'];

    protected $hidden = ['password'];

    public static function current(): ?self
    {
        return self::query()->orderBy('id')->first();
    }
}
