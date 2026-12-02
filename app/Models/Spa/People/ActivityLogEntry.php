<?php

declare(strict_types=1);

namespace App\Models\Spa\People;

use Illuminate\Database\Eloquent\Model;

/**
 * One staff action on a person (people_activity_logs).
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string|null $actor_name
 * @property string $action
 * @property string $entity
 * @property int $entity_id
 * @property array<string, mixed>|null $meta
 * @property \Illuminate\Support\Carbon|null $created_at
 */
final class ActivityLogEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'people_activity_logs';

    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array', 'actor_id' => 'integer', 'entity_id' => 'integer'];
}
