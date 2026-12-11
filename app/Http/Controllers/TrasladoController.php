<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Location;
use App\Models\LocationStock;
use App\Models\Traslado;
use App\Models\productos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrasladoController extends Controller
{
    /**
     * Historial de traslados entre ubicaciones (RF-019).
     */
    public function index(Request $request)
    {
        $query = Traslado::with(['origen', 'destino', 'producto', 'usuario'])
            ->orderByDesc('id');

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('codigo', 'like', "%{$buscar}%")
                  ->orWhere('observaciones', 'like', "%{$buscar}%")
                  ->orWhereHas('producto', fn ($p) => $p->where('nombre', 'like', "%{$buscar}%")->orWhere('codigo', 'like', "%{$buscar}%"));
            });
        }

        if ($request->filled('origen_id')) {
            $query->where('origen_id', $request->origen_id);
        }

        if ($request->filled('destino_id')) {
            $query->where('destino_id', $request->destino_id);
        }

        $traslados = $query->paginate(12)->withQueryString();
        $ubicaciones = Location::orderBy('name')->get();

        return view('traslados.index', compact('traslados', 'ubicaciones'));
    }

    /**
     * Formulario para registrar un traslado entre ubicaciones (RF-017, RF-019).
     */
    public function create(Request $request)
    {
        $ubicaciones = Location::where('is_active', true)
            ->with('parentLocation')
            ->orderBy('name')
            ->get();

        $stocksDisponibles = LocationStock::with(['producto', 'ubicacion'])
            ->where('cantidad', '>', 0)
            ->whereHas('ubicacion', fn ($q) => $q->where('is_active', true))
            ->whereHas('producto', fn ($q) => $q->where('estado', 'activo'))
            ->get();

        // Estructura agrupada por ubicación origen para selector dinámico en JS
        $inventarioPorOrigen = [];
        foreach ($stocksDisponibles as $stock) {
            $inventarioPorOrigen[$stock->ubicacion_id][] = [
                'producto_id' => $stock->producto_id,
                'codigo' => $stock->producto->codigo,
                'nombre' => $stock->producto->nombre,
                'unidad' => $stock->producto->unidad,
                'cantidad' => (int) $stock->cantidad,
            ];
        }

        $origenSeleccionado = $request->input('origen_id');
        $productoSeleccionado = $request->input('producto_id');

        return view('traslados.create', compact(
            'ubicaciones',
            'inventarioPorOrigen',
            'origenSeleccionado',
            'productoSeleccionado'
        ));
    }

    /**
     * Ejecutar traslado atómico entre ubicaciones conservando stock global (RF-019).
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'origen_id' => [
                'required',
                Rule::exists('locations', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'destino_id' => [
                'required',
                'different:origen_id',
                Rule::exists('locations', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'producto_id' => [
                'required',
                Rule::exists('productos', 'id')->where(fn ($q) => $q->where('estado', 'activo')),
            ],
            'cantidad' => ['required', 'integer', 'min:1'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'origen_id.required' => 'Debe seleccionar la ubicación de origen.',
            'origen_id.exists' => 'La ubicación de origen no existe o está inactiva.',
            'destino_id.required' => 'Debe seleccionar la ubicación de destino.',
            'destino_id.different' => 'La ubicación de destino debe ser diferente a la de origen.',
            'destino_id.exists' => 'La ubicación de destino no existe o está inactiva.',
            'producto_id.required' => 'Debe seleccionar un producto.',
            'producto_id.exists' => 'El producto seleccionado no existe o está inactivo.',
            'cantidad.required' => 'La cantidad a trasladar es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad a trasladar debe ser al menos 1.',
        ]);

        $traslado = DB::transaction(function () use ($datos) {
            $origen = Location::whereKey($datos['origen_id'])->lockForUpdate()->firstOrFail();
            $destino = Location::whereKey($datos['destino_id'])->lockForUpdate()->firstOrFail();
            $producto = productos::whereKey($datos['producto_id'])->lockForUpdate()->firstOrFail();

            if (!$origen->is_active || !$destino->is_active) {
                throw ValidationException::withMessages([
                    'origen_id' => 'Tanto la ubicación de origen como la de destino deben estar activas.',
                ]);
            }

            $stockOrigen = LocationStock::where('ubicacion_id', $origen->id)
                ->where('producto_id', $producto->id)
                ->lockForUpdate()
                ->first();

            $disponible = $stockOrigen ? (int) $stockOrigen->cantidad : 0;

            if ($disponible < (int) $datos['cantidad']) {
                throw ValidationException::withMessages([
                    'cantidad' => "Stock insuficiente en la ubicación de origen [{$origen->code}]. Disponible: {$disponible}.",
                ]);
            }

            $stockOrigen->decrement('cantidad', (int) $datos['cantidad']);

            $stockDestino = LocationStock::firstOrCreate(
                [
                    'ubicacion_id' => $destino->id,
                    'producto_id' => $producto->id,
                ],
                ['cantidad' => 0]
            );

            $antesDestino = (int) $stockDestino->cantidad;
            LocationStock::whereKey($stockDestino->id)
                ->lockForUpdate()
                ->increment('cantidad', (int) $datos['cantidad']);

            $codigo = $this->generarCodigoTraslado();

            $registro = Traslado::create([
                'codigo' => $codigo,
                'origen_id' => $origen->id,
                'destino_id' => $destino->id,
                'producto_id' => $producto->id,
                'cantidad' => (int) $datos['cantidad'],
                'usuario_id' => auth()->id(),
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            Auditoria::registrar(
                'TRASLADAR_EXISTENCIAS',
                'Ubicaciones',
                "Traslado [{$codigo}] de {$datos['cantidad']} unidad(es) de [{$producto->codigo}] {$producto->nombre} desde [{$origen->code}] hacia [{$destino->code}].",
                [
                    'traslado_id' => $registro->id,
                    'producto_id' => $producto->id,
                    'cantidad' => (int) $datos['cantidad'],
                    'stock_global_conservado' => (int) $producto->stock,
                    'origen' => [
                        'id' => $origen->id,
                        'code' => $origen->code,
                        'antes' => $disponible,
                        'despues' => $disponible - (int) $datos['cantidad'],
                    ],
                    'destino' => [
                        'id' => $destino->id,
                        'code' => $destino->code,
                        'antes' => $antesDestino,
                        'despues' => $antesDestino + (int) $datos['cantidad'],
                    ],
                ]
            );

            return $registro;
        });

        return redirect()
            ->route('traslados.index')
            ->with('success', "Traslado {$traslado->codigo} realizado correctamente. El stock global se mantiene sin cambios.");
    }

    private function generarCodigoTraslado(): string
    {
        $prefijo = 'TR-' . now()->format('Ymd') . '-';
        $ultimo = Traslado::where('codigo', 'like', "{$prefijo}%")->orderByDesc('id')->value('codigo');

        $consecutivo = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo, $match)) {
            $consecutivo = ((int) $match[1]) + 1;
        }

        return $prefijo . str_pad((string) $consecutivo, 4, '0', STR_PAD_LEFT);
    }
}
