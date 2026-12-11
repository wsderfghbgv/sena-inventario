<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class productos extends Model
{
    use HasFactory;

    protected $table = 'productos';

    /**
     * Unidades de medida permitidas (abreviatura => etiqueta)
     */
    public const UNIDADES = [
        'g' => 'Gramos (g)',
        'kg' => 'Kilos (kg)',
        't' => 'Toneladas (t)',
    ];

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'categoria',
        'unidad',
        'stock',
        'estado'
    ];

    /**
     * Scope para consultar únicamente productos activos
     * (RF-004: Bloqueo de operaciones para productos inactivos en entradas/salidas)
     */
    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }

    /**
     * Verificar si el producto se encuentra activo
     */
    public function estaActivo(): bool
    {
        return $this->estado === 'activo';
    }

    /**
     * Existencias de este producto distribuidas por ubicación (RF-014, RF-017).
     */
    public function locationStocks(): HasMany
    {
        return $this->hasMany(LocationStock::class, 'producto_id');
    }
}