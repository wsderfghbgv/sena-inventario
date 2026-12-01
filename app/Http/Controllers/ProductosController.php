<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\productos;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductosController extends Controller
{
    // Mostrar listado de productos con búsqueda y filtros
    public function index(Request $request)
    {
        $query = productos::query();

        // Filtro por texto: código o nombre
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('codigo', 'like', "%{$buscar}%")
                  ->orWhere('nombre', 'like', "%{$buscar}%");
            });
        }

        // Filtro por categoría
        if ($request->filled('categoria')) {
            $query->where('categoria', $request->categoria);
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        $productos = $query->orderBy('created_at', 'desc')->get();

        $categorias = [
            'Tecnología y Cómputo',
            'Periféricos y Conectividad',
            'Electrónica y Robótica',
            'Herramientas',
            'Equipos de Medición',
            'Materiales e Insumos',
            'Elementos de Protección (EPP)',
            'Mobiliario y Enseres',
            'Papelería y Oficina',
            'Otros'
        ];

        return view('productos.index', compact('productos', 'categorias'));
    }

    // Mostrar formulario de creación
    public function create()
    {
        $unidades = productos::UNIDADES;
        return view('productos.create', compact('unidades'));
    }

    // RF-001: Guardar nuevo producto (sin alterar existencias)
    public function store(Request $request)
    {
        $datos = $this->validateProducto($request, true);

        $nuevoProducto = productos::create([
            'codigo' => $datos['codigo'],
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? null,
            'categoria' => $datos['categoria'],
            'unidad' => $datos['unidad'],
            'stock' => 0,
            'estado' => $datos['estado'] ?? 'activo',
        ]);

        // RF-023: Registro de acción crítica en auditoría
        Auditoria::registrar(
            'CREAR_PRODUCTO',
            'Productos',
            "Creación del producto [{$nuevoProducto->codigo}] {$nuevoProducto->nombre}.",
            [
                'codigo' => $nuevoProducto->codigo,
                'nombre' => $nuevoProducto->nombre,
                'categoria' => $nuevoProducto->categoria,
                'estado' => $nuevoProducto->estado,
            ]
        );

        return redirect()->route('productos.index')->with('success', 'Producto registrado exitosamente.');
    }

    // Mostrar detalle de un producto
    public function show($id)
    {
        $producto = productos::findOrFail($id);
        return view('productos.show', compact('producto'));
    }

    // Mostrar formulario de edición
    public function edit($id)
    {
        $producto = productos::findOrFail($id);
        $unidades = productos::UNIDADES;
        return view('productos.edit', compact('producto', 'unidades'));
    }

    // Modificar datos y cambiar estado conservando historial
    public function update(Request $request, $id)
    {
        $producto = productos::findOrFail($id);

        $datos = $this->validateProducto($request, false, $producto->unidad);
        
        $datosPrevios = [
            'nombre' => $producto->nombre,
            'categoria' => $producto->categoria,
            'estado' => $producto->estado,
        ];

        $producto->update([
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? null,
            'categoria' => $datos['categoria'],
            'unidad' => $datos['unidad'],
            'estado' => $datos['estado'],
        ]);

        // RF-023: Registro de actualización en auditoría
        Auditoria::registrar(
            'ACTUALIZAR_PRODUCTO',
            'Productos',
            "Modificación del producto [{$producto->codigo}] {$producto->nombre}.",
            [
                'antes' => $datosPrevios,
                'despues' => [
                    'nombre' => $producto->nombre,
                    'categoria' => $producto->categoria,
                    'estado' => $producto->estado,
                ]
            ]
        );

        return redirect()->route('productos.index')->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Validar datos de producto sin permitir espacios en código, nombre ni unidad,
     * combinando la cantidad numérica con la abreviatura de unidad (g, kg, t).
     */
    private function validateProducto(Request $request, bool $isCreate = true, ?string $unidadActual = null): array
    {
        $unidadesPermitidas = array_keys(productos::UNIDADES);
        if (!$isCreate && !empty($unidadActual) && !preg_match('/\s/u', $unidadActual)) {
            $unidadesPermitidas[] = $unidadActual;
        }

        $rules = [
            'nombre' => ['required', 'string', 'max:255', 'regex:/^\S+$/u'],
            'descripcion' => ['nullable', 'string'],
            'categoria' => ['required', 'string', 'max:255'],
            'unidad_cantidad' => ['nullable', 'numeric', 'gt:0', 'regex:/^\S+$/u'],
            'unidad_tipo' => ['nullable', 'string', 'max:50', 'regex:/^\S+$/u', Rule::in($unidadesPermitidas)],
            'unidad' => ['nullable', 'string', 'max:50', 'regex:/^\S+$/u'],
            'estado' => ['required', 'string', 'in:activo,inactivo'],
        ];

        if ($isCreate) {
            $rules['codigo'] = ['required', 'string', 'max:255', 'unique:productos,codigo', 'regex:/^\S+$/u'];
        }

        $validated = $request->validate($rules, [
            'codigo.regex' => 'El código único no puede contener espacios.',
            'nombre.regex' => 'El nombre no puede contener espacios.',
            'unidad_cantidad.numeric' => 'La cantidad de la unidad de medida debe ser un número válido.',
            'unidad_cantidad.gt' => 'La cantidad de la unidad de medida debe ser mayor a cero.',
            'unidad_cantidad.regex' => 'La cantidad de la unidad de medida no puede contener espacios.',
            'unidad_tipo.regex' => 'La unidad de medida no puede contener espacios.',
            'unidad_tipo.in' => 'La unidad de medida seleccionada no es válida.',
            'unidad.regex' => 'La unidad de medida no puede contener espacios.',
        ]);

        if ($request->filled('unidad_cantidad') && !$request->filled('unidad_tipo')) {
            throw ValidationException::withMessages([
                'unidad_tipo' => 'Seleccione una unidad de medida (g, kg o t) para la cantidad ingresada.',
            ]);
        }

        if ($request->filled('unidad_tipo')) {
            $cantidad = $request->filled('unidad_cantidad') ? (string) $validated['unidad_cantidad'] : '';
            $validated['unidad'] = $cantidad . $validated['unidad_tipo'];
        } elseif ($request->filled('unidad')) {
            if (!preg_match('/^([0-9]+(?:\.[0-9]+)?)?(g|kg|t)$/u', $validated['unidad']) && !in_array($validated['unidad'], $unidadesPermitidas, true)) {
                throw ValidationException::withMessages([
                    'unidad' => 'La unidad de medida seleccionada no es válida.',
                ]);
            }
        } else {
            $validated['unidad'] = 'Unidad';
        }

        return $validated;
    }

    // RF-004: Eliminar producto asegurando no borrar registros con historial
    public function destroy($id)
    {
        $producto = productos::findOrFail($id);

        try {
            $infoEliminado = [
                'codigo' => $producto->codigo,
                'nombre' => $producto->nombre,
            ];

            $producto->delete();

            // RF-023: Registro de eliminación en auditoría
            Auditoria::registrar(
                'ELIMINAR_PRODUCTO',
                'Productos',
                "Eliminación del producto [{$infoEliminado['codigo']}] {$infoEliminado['nombre']}.",
                $infoEliminado
            );

            return redirect()->route('productos.index')->with('success', 'Producto eliminado exitosamente.');
        } catch (QueryException $e) {
            return redirect()->route('productos.index')->with(
                'error',
                "No se puede eliminar el producto '{$producto->nombre}' porque tiene movimientos o registros asociados en el sistema. En su lugar, puede inactivarlo desde la opción Editar."
            );
        }
    }
}
