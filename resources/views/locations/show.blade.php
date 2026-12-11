@extends('layouts.app')

@section('content')
{{-- RF-014, RF-016: Consulta de ubicación, jerarquía y existencias almacenadas --}}
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="mb-1 fw-bold">Detalles de la Ubicación</h3>
                        <small class="text-muted">{{ $location->rutaJerarquica() }}</small>
                    </div>
                    @if($location->is_active)
                        <span class="badge bg-success fs-6">Activo</span>
                    @else
                        <span class="badge bg-secondary fs-6">Inactivo</span>
                    @endif
                </div>

                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between py-2">
                        <strong>Código:</strong>
                        <span class="font-monospace fw-bold">{{ $location->code }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-2">
                        <strong>Nombre:</strong>
                        <span>{{ $location->name }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-2">
                        <strong>Tipo:</strong>
                        <span class="badge bg-info text-dark">{{ $location->tipo_etiqueta }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-2">
                        <strong>Pertenece a (Ubicación Padre):</strong>
                        <span>{{ $location->parentLocation ? $location->parentLocation->name . ' (' . $location->parentLocation->code . ')' : 'Principal (Ubicación raíz)' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-2">
                        <strong>Coordenadas en Plano 2D:</strong>
                        <span>
                            @if($location->grid_row && $location->grid_column)
                                Fila {{ $location->grid_row }}, Columna {{ $location->grid_column }}
                            @else
                                Sin asignar
                            @endif
                        </span>
                    </li>
                    <li class="list-group-item py-2">
                        <strong>Descripción:</strong>
                        <p class="text-muted mb-0 mt-1">{{ $location->description ?? 'Sin descripción registrada.' }}</p>
                    </li>
                    @if($location->children->count() > 0)
                        <li class="list-group-item py-2">
                            <strong>Sub-ubicaciones contenidas ({{ $location->children->count() }}):</strong>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                @foreach($location->children as $child)
                                    <a href="{{ route('locations.show', $child->id) }}" class="badge bg-light text-dark border text-decoration-none p-2">
                                        {{ $child->name }} ({{ $child->tipo_etiqueta }})
                                    </a>
                                @endforeach
                            </div>
                        </li>
                    @endif
                </ul>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex gap-2">
                        <a href="{{ route('locations.index') }}" class="btn btn-secondary">Volver al listado</a>
                        @if(Auth::user()?->tienePermiso('locations.plano'))
                            <a href="{{ route('locations.plano') }}" class="btn btn-outline-secondary">Ver Plano 2D</a>
                        @endif
                    </div>

                    <div class="d-flex gap-2">
                        @if($location->is_active && $location->stocks->sum('cantidad') > 0 && Auth::user()?->tienePermiso('traslados.crear'))
                            <a href="{{ route('traslados.create', ['origen_id' => $location->id]) }}" class="btn btn-info">
                                Trasladar existencias
                            </a>
                        @endif
                        @if(Auth::user()?->tienePermiso('locations.editar'))
                            <form action="{{ route('locations.estado', $location->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn {{ $location->is_active ? 'btn-warning' : 'btn-info' }}">
                                    {{ $location->is_active ? 'Inactivar' : 'Activar' }}
                                </button>
                            </form>
                            <a href="{{ route('locations.edit', $location->id) }}" class="btn btn-accion-editar">
                                Editar Ubicación
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Existencias directas en esta ubicación -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Productos almacenados en esta ubicación</h5>
                <span class="badge bg-success">Total directo: {{ $location->stocks->sum('cantidad') }} uds</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Código</th>
                                <th>Producto</th>
                                <th>Unidad</th>
                                <th class="text-center">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($location->stocks as $stock)
                                <tr>
                                    <td class="ps-3 font-monospace">{{ $stock->producto->codigo ?? '—' }}</td>
                                    <td>{{ $stock->producto->nombre ?? 'Producto no disponible' }}</td>
                                    <td>{{ $stock->producto->unidad ?? '—' }}</td>
                                    <td class="text-center fw-bold">{{ $stock->cantidad }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        No hay existencias almacenadas directamente en esta ubicación.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($existenciasHijos->isNotEmpty())
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Existencias en sub-ubicaciones contenidas</h5>
                    <span class="badge bg-info text-dark">
                        Total sub-ubicaciones: {{ $existenciasHijos->sum(fn ($item) => $item['stock']->cantidad) }} uds
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Sub-ubicación</th>
                                    <th>Código Producto</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($existenciasHijos as $item)
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('locations.show', $item['ubicacion']->id) }}" class="text-decoration-none fw-semibold">
                                                [{{ $item['ubicacion']->code }}] {{ $item['ubicacion']->name }}
                                            </a>
                                        </td>
                                        <td class="font-monospace">{{ $item['stock']->producto->codigo ?? '—' }}</td>
                                        <td>{{ $item['stock']->producto->nombre ?? '—' }}</td>
                                        <td class="text-center fw-bold">{{ $item['stock']->cantidad }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
