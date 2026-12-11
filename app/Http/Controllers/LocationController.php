<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    /**
     * Listado de ubicaciones con filtros, jerarquía y resumen de existencias (RF-014).
     */
    public function index(Request $request)
    {
        $query = Location::with([
            'parentLocation',
            'children',
            'stocks' => fn ($q) => $q->where('cantidad', '>', 0),
        ]);

        // Filtro por término de búsqueda (código, nombre o descripción)
        $search = $request->input('buscar', $request->input('search'));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtro por Tipo de ubicación
        $type = $request->input('tipo', $request->input('type'));
        if (!empty($type) && $type !== 'all') {
            $query->where('type', $type);
        }

        // Filtro por Estado (activo/inactivo)
        $status = $request->input('estado', $request->input('status'));
        if (!empty($status) && $status !== 'all') {
            $isActive = in_array($status, ['activo', 'active', '1', 1], true);
            $query->where('is_active', $isActive);
        }

        $locations = $query->latest()->paginate(10)->withQueryString();
        $totalActive = Location::where('is_active', true)->count();
        $allTypes = Location::TIPOS;

        return view('locations.index', compact('locations', 'totalActive', 'allTypes'));
    }

    /**
     * Plano interactivo 2D con CSS Grid y detalle dinámico de existencias (RF-018).
     */
    public function plano(Request $request)
    {
        $todas = Location::with([
            'parentLocation',
            'children',
            'stocks' => fn ($q) => $q->where('cantidad', '>', 0)->with('producto'),
        ])->orderBy('grid_row')->orderBy('grid_column')->orderBy('name')->get();

        $contenedores = $todas->filter(fn ($loc) => in_array($loc->type, ['bodega', 'ambiente', 'zona'], true) || is_null($loc->parent_id));
        $bodegaId = $request->integer('bodega_id') ?: null;
        $buscar = trim((string) $request->input('buscar', ''));

        $visibles = $todas;
        if ($bodegaId) {
            $raiz = $todas->firstWhere('id', $bodegaId);
            if ($raiz) {
                $idsSubarbol = $raiz->obtenerIdsSubarbol();
                $visibles = $todas->whereIn('id', $idsSubarbol)->values();
            }
        }

        $porId = $todas->keyBy('id');
        $mapaUbicaciones = [];

        foreach ($todas as $loc) {
            $productosDirectos = $loc->stocks
                ->filter(fn ($s) => $s->cantidad > 0 && $s->producto)
                ->map(fn ($s) => [
                    'producto_id' => $s->producto_id,
                    'codigo' => $s->producto->codigo,
                    'nombre' => $s->producto->nombre,
                    'unidad' => $s->producto->unidad,
                    'cantidad' => (int) $s->cantidad,
                ])->values()->all();

            $idsSubarbol = $loc->obtenerIdsSubarbol();
            $productosHijos = [];
            foreach ($idsSubarbol as $subId) {
                if ($subId === $loc->id) {
                    continue;
                }
                $sub = $porId->get($subId);
                if (!$sub) {
                    continue;
                }
                foreach ($sub->stocks as $stock) {
                    if ($stock->cantidad > 0 && $stock->producto) {
                        $productosHijos[] = [
                            'ubicacion_id' => $sub->id,
                            'ubicacion_codigo' => $sub->code,
                            'ubicacion_nombre' => $sub->name,
                            'ubicacion_tipo' => $sub->tipo_etiqueta,
                            'producto_id' => $stock->producto_id,
                            'codigo' => $stock->producto->codigo,
                            'nombre' => $stock->producto->nombre,
                            'unidad' => $stock->producto->unidad,
                            'cantidad' => (int) $stock->cantidad,
                        ];
                    }
                }
            }

            $totalDirecto = array_sum(array_column($productosDirectos, 'cantidad'));
            $totalHijos = array_sum(array_column($productosHijos, 'cantidad'));

            $mapaUbicaciones[$loc->id] = [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'type' => $loc->type,
                'tipo_etiqueta' => $loc->tipo_etiqueta,
                'description' => $loc->description,
                'is_active' => (bool) $loc->is_active,
                'parent_id' => $loc->parent_id,
                'parent_name' => $loc->parentLocation?->name,
                'ruta' => $loc->rutaJerarquica(),
                'grid_row' => $loc->grid_row,
                'grid_column' => $loc->grid_column,
                'productos_directos' => $productosDirectos,
                'productos_sububicaciones' => $productosHijos,
                'total_unidades_directas' => $totalDirecto,
                'total_unidades_totales' => $totalDirecto + $totalHijos,
                'show_url' => route('locations.show', $loc->id),
                'edit_url' => route('locations.edit', $loc->id),
                'traslado_url' => route('traslados.create', ['origen_id' => $loc->id]),
                'entrada_url' => route('entradas.create', ['ubicacion_id' => $loc->id]),
            ];
        }

        $conCoordenadas = $visibles->filter(fn ($l) => $l->grid_row && $l->grid_column)->values();
        $sinCoordenadas = $visibles->filter(fn ($l) => !$l->grid_row || !$l->grid_column)->values();

        $maxRow = max(4, (int) $conCoordenadas->max('grid_row'));
        $maxCol = max(6, (int) $conCoordenadas->max('grid_column'));

        $celdas = [];
        foreach ($conCoordenadas as $loc) {
            $celdas["{$loc->grid_row}-{$loc->grid_column}"][] = $loc;
        }

        $zonas = $visibles->where('type', 'zona')->values();

        return view('locations.plano', compact(
            'contenedores',
            'bodegaId',
            'buscar',
            'visibles',
            'conCoordenadas',
            'sinCoordenadas',
            'maxRow',
            'maxCol',
            'celdas',
            'zonas',
            'mapaUbicaciones'
        ));
    }

    /**
     * Formulario de registro de ubicación (RF-013).
     */
    public function create()
    {
        $locations = Location::orderBy('name')->get();
        $tipos = Location::TIPOS;

        return view('locations.create', compact('locations', 'tipos'));
    }

    /**
     * Guardar nueva ubicación física jerárquica (RF-013).
     */
    public function store(Request $request)
    {
        $datosValidos = $this->validateLocation($request);

        $location = Location::create($datosValidos);

        Auditoria::registrar(
            'CREAR_UBICACION',
            'Ubicaciones',
            "Registro de ubicación [{$location->code}] {$location->name} ({$location->tipo_etiqueta}).",
            [
                'id' => $location->id,
                'code' => $location->code,
                'type' => $location->type,
                'parent_id' => $location->parent_id,
                'is_active' => $location->is_active,
            ]
        );

        return redirect()->route('locations.index')->with('success', 'Ubicación registrada correctamente.');
    }

    /**
     * Consultar detalle de ubicación y existencias almacenadas (RF-014).
     */
    public function show(string $id)
    {
        $location = Location::with([
            'parentLocation',
            'children.stocks' => fn ($q) => $q->where('cantidad', '>', 0)->with('producto'),
            'stocks' => fn ($q) => $q->where('cantidad', '>', 0)->with('producto'),
        ])->findOrFail($id);

        $idsSubarbol = $location->obtenerIdsSubarbol();
        $subUbicacionesIds = array_values(array_diff($idsSubarbol, [$location->id]));

        $existenciasHijos = collect();
        if (!empty($subUbicacionesIds)) {
            $existenciasHijos = Location::whereIn('id', $subUbicacionesIds)
                ->with(['stocks' => fn ($q) => $q->where('cantidad', '>', 0)->with('producto')])
                ->get()
                ->flatMap(fn ($sub) => $sub->stocks->map(fn ($stock) => [
                    'ubicacion' => $sub,
                    'stock' => $stock,
                ]));
        }

        return view('locations.show', compact('location', 'existenciasHijos'));
    }

    /**
     * Formulario de edición de ubicación (RF-015).
     */
    public function edit(string $id)
    {
        $location = Location::findOrFail($id);
        $idsExcluidos = $location->obtenerIdsSubarbol();
        $locations = Location::whereNotIn('id', $idsExcluidos)->orderBy('name')->get();
        $tipos = Location::TIPOS;

        return view('locations.edit', compact('location', 'locations', 'tipos'));
    }

    /**
     * Actualizar datos, jerarquía, coordenadas y estado de ubicación (RF-015, RF-016).
     */
    public function update(Request $request, string $id)
    {
        $location = Location::findOrFail($id);

        $datosValidos = $this->validateLocation($request, $location);

        if ($location->generariaCiclo($datosValidos['parent_id'] ? (int) $datosValidos['parent_id'] : null)) {
            throw ValidationException::withMessages([
                'parent_id' => 'La ubicación padre seleccionada generaría una referencia circular inválida.',
            ]);
        }

        // RF-016: No permitir inactivar si la ubicación o sus sub-ubicaciones tienen existencias
        if ($location->is_active && !$datosValidos['is_active']) {
            $existencias = $location->totalExistenciasConHijos();
            if ($existencias > 0) {
                throw ValidationException::withMessages([
                    'is_active' => "No se puede inactivar la ubicación porque tiene {$existencias} unidad(es) en existencia.",
                ]);
            }
        }

        $antes = [
            'code' => $location->code,
            'name' => $location->name,
            'type' => $location->type,
            'parent_id' => $location->parent_id,
            'is_active' => $location->is_active,
            'grid_row' => $location->grid_row,
            'grid_column' => $location->grid_column,
        ];

        $location->update($datosValidos);

        Auditoria::registrar(
            'ACTUALIZAR_UBICACION',
            'Ubicaciones',
            "Actualización de ubicación [{$location->code}] {$location->name}.",
            [
                'antes' => $antes,
                'despues' => [
                    'code' => $location->code,
                    'name' => $location->name,
                    'type' => $location->type,
                    'parent_id' => $location->parent_id,
                    'is_active' => $location->is_active,
                    'grid_row' => $location->grid_row,
                    'grid_column' => $location->grid_column,
                ],
            ]
        );

        return redirect()->route('locations.index')->with('success', 'Ubicación actualizada correctamente.');
    }

    /**
     * Activar o inactivar ubicación física con validación de existencias (RF-016).
     */
    public function cambiarEstado(string $id)
    {
        $location = Location::findOrFail($id);
        $nuevoEstado = !$location->is_active;

        if (!$nuevoEstado) {
            $existencias = $location->totalExistenciasConHijos();
            if ($existencias > 0) {
                return redirect()->back()->with(
                    'error',
                    "No se puede inactivar la ubicación [{$location->code}] {$location->name} porque tiene {$existencias} unidad(es) en existencia."
                );
            }
        }

        $location->update(['is_active' => $nuevoEstado]);

        $etiqueta = $nuevoEstado ? 'Activación' : 'Inactivación';
        Auditoria::registrar(
            'CAMBIAR_ESTADO_UBICACION',
            'Ubicaciones',
            "{$etiqueta} de la ubicación [{$location->code}] {$location->name}.",
            ['ubicacion_id' => $location->id, 'is_active' => $nuevoEstado]
        );

        $mensaje = $nuevoEstado
            ? "Ubicación [{$location->code}] activada correctamente."
            : "Ubicación [{$location->code}] inactivada correctamente.";

        return redirect()->back()->with('success', $mensaje);
    }

    /**
     * Eliminar ubicación solo si no tiene historial ni existencias.
     */
    public function destroy(string $id)
    {
        $location = Location::findOrFail($id);

        if (Location::where('parent_id', $location->id)->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'No se puede eliminar porque tiene sub-ubicaciones asignadas.');
        }

        if ($location->totalExistencias() > 0) {
            return redirect()->route('locations.index')
                ->with('error', 'No se puede eliminar porque tiene existencias almacenadas.');
        }

        if (DB::table('entradas')->where('ubicacion_id', $location->id)->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'No se puede eliminar porque tiene entradas asociadas.');
        }

        if (DB::table('traslados')->where('origen_id', $location->id)->orWhere('destino_id', $location->id)->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'No se puede eliminar porque tiene traslados históricos asociados.');
        }

        $info = [
            'code' => $location->code,
            'name' => $location->name,
            'type' => $location->type,
        ];

        DB::table('location_stocks')->where('ubicacion_id', $location->id)->delete();
        $location->delete();

        Auditoria::registrar(
            'ELIMINAR_UBICACION',
            'Ubicaciones',
            "Eliminación de ubicación [{$info['code']}] {$info['name']}.",
            $info
        );

        return redirect()->route('locations.index')
            ->with('success', 'Ubicación eliminada correctamente.');
    }

    /**
     * Validación compartida para creación y edición de ubicaciones.
     */
    private function validateLocation(Request $request, ?Location $location = null): array
    {
        $uniqueCodeRule = Rule::unique('locations', 'code');
        if ($location) {
            $uniqueCodeRule->ignore($location->id);
        }

        $datos = $request->validate([
            'code' => ['required', 'string', 'max:100', 'regex:/^\S+$/u', $uniqueCodeRule],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(array_keys(Location::TIPOS))],
            'parent_id' => ['nullable', 'exists:locations,id'],
            'is_active' => ['nullable', 'boolean'],
            'grid_row' => ['nullable', 'integer', 'min:1', 'max:50'],
            'grid_column' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [
            'code.required' => 'El código de la ubicación es obligatorio.',
            'code.unique' => 'Ya existe una ubicación registrada con este código.',
            'code.regex' => 'El código de la ubicación no puede contener espacios.',
            'name.required' => 'El nombre de la ubicación es obligatorio.',
            'type.required' => 'Debe seleccionar un tipo de ubicación.',
            'type.in' => 'El tipo de ubicación seleccionado no es válido.',
            'grid_row.integer' => 'La fila del plano debe ser un número entero.',
            'grid_row.min' => 'La fila mínima en el plano es 1.',
            'grid_column.integer' => 'La columna del plano debe ser un número entero.',
            'grid_column.min' => 'La columna mínima en el plano es 1.',
        ]);

        $tieneFila = isset($datos['grid_row']) && $datos['grid_row'] !== '';
        $tieneColumna = isset($datos['grid_column']) && $datos['grid_column'] !== '';

        if ($tieneFila !== $tieneColumna) {
            throw ValidationException::withMessages([
                'grid_row' => 'Debe indicar tanto la fila como la columna para ubicarla en el plano 2D.',
            ]);
        }

        $datos['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($location ? $location->is_active : true);

        $datos['parent_id'] = !empty($datos['parent_id']) ? (int) $datos['parent_id'] : null;
        $datos['grid_row'] = $tieneFila ? (int) $datos['grid_row'] : null;
        $datos['grid_column'] = $tieneColumna ? (int) $datos['grid_column'] : null;

        return $datos;
    }
}
