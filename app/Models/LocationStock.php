<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationStock extends Model
{
    protected $table = 'location_stocks';

    protected $fillable = [
        'ubicacion_id',
        'producto_id',
        'cantidad',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'ubicacion_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(productos::class, 'producto_id');
    }
}
