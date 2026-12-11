<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Traslado extends Model
{
    protected $table = 'traslados';

    protected $fillable = [
        'codigo',
        'origen_id',
        'destino_id',
        'producto_id',
        'cantidad',
        'usuario_id',
        'observaciones',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    public function origen(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origen_id');
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destino_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(productos::class, 'producto_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
