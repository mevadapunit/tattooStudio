<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BodyPlacementMapping extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'body_placement_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'body_placement_name',
        'body_placement_value',
        'placement_id',
    ];

    /**
     * Get the placement associated with this body placement mapping.
     */
    public function placement()
    {
        return $this->belongsTo(Placement::class, 'placement_id', 'id');
    }
}
