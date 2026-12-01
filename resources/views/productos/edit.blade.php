@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="mb-4">Editar Producto</h3>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('productos.update', $producto->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Código Único (No modificable):</label>
                        <input type="text" class="form-control" value="{{ $producto->codigo }}" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre:</label>
                        <input type="text" name="nombre" id="nombre" class="form-control sin-espacios" value="{{ old('nombre', $producto->nombre) }}" pattern="\S+" title="No se permiten espacios" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción:</label>
                        <textarea name="descripcion" class="form-control" rows="2">{{ old('descripcion', $producto->descripcion) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="categoria" class="form-label">Categoría:</label>
                        <select name="categoria" id="categoria" class="form-select" required>
                            <option value=""> Seleccione una categoría </option>
                            @php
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
                                $catSeleccionada = old('categoria', $producto->categoria);
                            @endphp
                            @if(!in_array($catSeleccionada, $categorias) && !empty($catSeleccionada))
                                <option value="{{ $catSeleccionada }}" selected>{{ $catSeleccionada }}</option>
                            @endif
                            @foreach($categorias as $cat)
                                <option value="{{ $cat }}" {{ $catSeleccionada == $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="unidad_cantidad" class="form-label">Unidad de Medida (Opcional):</label>
                        @php
                            $cantidadActual = '';
                            $tipoActual = '';
                            if (!empty($producto->unidad) && $producto->unidad !== 'Unidad') {
                                if (preg_match('/^([0-9]+(?:\.[0-9]+)?)(g|kg|t)$/i', $producto->unidad, $coincidencia)) {
                                    $cantidadActual = $coincidencia[1];
                                    $tipoActual = strtolower($coincidencia[2]);
                                } else {
                                    $tipoActual = $producto->unidad;
                                }
                            }
                            $unidadCantidadSeleccionada = old('unidad_cantidad', $cantidadActual);
                            $unidadTipoSeleccionada = old('unidad_tipo', $tipoActual);
                        @endphp
                        <div class="input-group">
                            <input type="number" name="unidad_cantidad" id="unidad_cantidad" class="form-control sin-espacios"
                                   value="{{ $unidadCantidadSeleccionada }}" placeholder="Cantidad (ej: 5)" min="0.01" step="any">
                            <select name="unidad_tipo" id="unidad_tipo" class="form-select">
                                <option value="">Seleccione una unidad</option>
                                @if(!empty($unidadTipoSeleccionada) && !array_key_exists($unidadTipoSeleccionada, $unidades))
                                    <option value="{{ $unidadTipoSeleccionada }}" selected>{{ $unidadTipoSeleccionada }}</option>
                                @endif
                                @foreach($unidades as $abreviatura => $etiqueta)
                                    <option value="{{ $abreviatura }}" {{ $unidadTipoSeleccionada == $abreviatura ? 'selected' : '' }}>
                                        {{ $etiqueta }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado:</label>
                        <select name="estado" id="estado" class="form-select" required>
                            <option value="activo" {{ $producto->estado == 'activo' ? 'selected' : '' }}>Activo</option>
                            <option value="inactivo" {{ $producto->estado == 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Actualizar</button>
                    <a href="{{ route('productos.index') }}" class="btn btn-secondary">Cancelar</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
