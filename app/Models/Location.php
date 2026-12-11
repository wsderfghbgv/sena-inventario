<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    /**
     * Jerarquía principal de ubicaciones (RF-013) + compatibilidad SENA.
     */
    public const TIPOS = [
        'bodega' => 'Bodega',
        'zona' => 'Zona',
        'estante' => 'Estante',
        'nivel' => 'Nivel',
        'espacio' => 'Espacio',
        'ambiente' => 'Ambiente',
        'mueble' => 'Mueble / Mesa',
        'compartimento' => 'Compartimento / Contenedor',
        'puesto' => 'Puesto de Trabajo',
    ];

    /**
     * Tipos principales recomendados para la jerarquía física (RF-013).
     */
    public const TIPOS_JERARQUIA = [
        'bodega' => 'Bodega',
        'zona' => 'Zona',
        'estante' => 'Estante',
        'nivel' => 'Nivel',
        'espacio' => 'Espacio',
    ];

    /**
     * Los atributos que se pueden asignar masivamente (Mass Assignment).
     * Esto por seguridad evita que se inyecten datos maliciosos en otras columnas.
     */
    protected $fillable = [
        'code', 
        'name', 
        'description',
        'type', 
        'parent_id', 
        'is_active', 
        'grid_row', 
        'grid_column'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'grid_row' => 'integer',
        'grid_column' => 'integer',
    ];

    /**
     * Obtiene la ubicación padre a la que pertenece esta ubicación.
     * Ejemplo: Si esto es un "Estante", retorna la "Zona" que lo contiene.
     * Relación: Muchos a Uno (Muchos estantes pertenecen a una zona).
     */
    public function parentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    /**
     * Obtiene todas las sub-ubicaciones contenidas dentro de esta ubicación.
     * Ejemplo: Si esto es una "Zona", retorna todos los "Estantes" que tiene adentro.
     * Relación: Uno a Muchos (Una zona tiene muchos estantes).
     */
    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    /**
     * Existencias de productos almacenadas directamente en esta ubicación (RF-014, RF-017).
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(LocationStock::class, 'ubicacion_id');
    }

    /**
     * Entradas registradas hacia esta ubicación.
     */
    public function entradas(): HasMany
    {
        return $this->hasMany(Entrada::class, 'ubicacion_id');
    }

    /**
     * Traslados donde esta ubicación fue origen.
     */
    public function trasladosOrigen(): HasMany
    {
        return $this->hasMany(Traslado::class, 'origen_id');
    }

    /**
     * Traslados donde esta ubicación fue destino.
     */
    public function trasladosDestino(): HasMany
    {
        return $this->hasMany(Traslado::class, 'destino_id');
    }

    /**
     * Etiqueta legible del tipo de ubicación.
     */
    public function getTipoEtiquetaAttribute(): string
    {
        return self::TIPOS[$this->type] ?? ucfirst((string) $this->type);
    }

    /**
     * Total de unidades almacenadas directamente en esta ubicación.
     */
    public function totalExistencias(): int
    {
        return (int) $this->stocks()->sum('cantidad');
    }

    /**
     * Total de unidades en esta ubicación y todas sus sub-ubicaciones descendientes (RF-016).
     */
    public function totalExistenciasConHijos(): int
    {
        $ids = $this->obtenerIdsSubarbol();
        return (int) LocationStock::whereIn('ubicacion_id', $ids)->sum('cantidad');
    }

    /**
     * Obtiene los IDs de esta ubicación y todos sus descendientes evitando ciclos.
     */
    public function obtenerIdsSubarbol(): array
    {
        $ids = [];
        $pendientes = [$this->id];

        while (!empty($pendientes)) {
            $actualId = array_shift($pendientes);
            if (in_array($actualId, $ids, true)) {
                continue;
            }
            $ids[] = $actualId;

            $hijos = self::where('parent_id', $actualId)->pluck('id')->all();
            foreach ($hijos as $hijoId) {
                if (!in_array($hijoId, $ids, true)) {
                    $pendientes[] = $hijoId;
                }
            }
        }

        return $ids;
    }

    /**
     * Verifica si asignar $posiblePadreId generaría una referencia circular (RF-015).
     */
    public function generariaCiclo(?int $posiblePadreId): bool
    {
        if (empty($posiblePadreId)) {
            return false;
        }
        if ($posiblePadreId === $this->id) {
            return true;
        }

        return in_array($posiblePadreId, $this->obtenerIdsSubarbol(), true);
    }

    /**
     * Ruta jerárquica completa desde la raíz (ej. Bodega > Zona > Estante).
     */
    public function rutaJerarquica(): string
    {
        $partes = [];
        $visitados = [];
        $actual = $this;

        while ($actual && !in_array($actual->id, $visitados, true)) {
            $visitados[] = $actual->id;
            array_unshift($partes, $actual->name);
            $actual = $actual->parentLocation;
        }

        return implode(' › ', $partes);
    }
}