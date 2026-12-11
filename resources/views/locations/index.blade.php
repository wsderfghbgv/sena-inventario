@extends('layouts.app')

@section('content')
{{-- RF-014, RF-016: Listado de ubicaciones, existencias y control de estado --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="mb-0">Listado de Ubicaciones</h1>
    <div class="d-flex gap-2">
        @if(Auth::user()?->tienePermiso('locations.plano'))
            <a href="{{ route('locations.plano') }}" class="btn btn-secondary">Ver Plano 2D</a>
        @endif
        @if(Auth::user()?->tienePermiso('locations.crear'))
            <a href="{{ route('locations.create') }}" class="btn btn-primary">+ Nueva Ubicación</a>
        @endif
    </div>
</div>

<!-- Barra de Búsqueda y Filtros -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('locations.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5 col-lg">
                    <label class="form-label small fw-bold">Buscar por Código o Nombre:</label>
                    <input type="text" name="buscar" class="form-control" placeholder="Ej: B01 o Estante" value="{{ request('buscar', request('search')) }}">
                </div>

                <div class="col-6 col-md-3 col-lg-3">
                    <label class="form-label small fw-bold">Tipo:</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos los tipos</option>
                        @foreach($allTypes as $val => $label)
                            <option value="{{ $val }}" {{ request('tipo', request('type')) == $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label small fw-bold">Estado:</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos los estados</option>
                        <option value="activo" {{ in_array(request('estado', request('status')), ['activo', 'active']) ? 'selected' : '' }}>Activo</option>
                        <option value="inactivo" {{ in_array(request('estado', request('status')), ['inactivo', 'inactive']) ? 'selected' : '' }}>Inactivo</option>
                    </select>
                </div>

                <div class="col-12 col-lg-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">Filtrar</button>
                    @if(request()->hasAny(['buscar', 'search', 'tipo', 'type', 'estado', 'status']))
                        <a href="{{ route('locations.index') }}" class="btn btn-outline-secondary flex-fill" title="Limpiar filtros">Limpiar</a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead style="background-color: #39A900; color: #fff;">
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Ubicación Padre</th>
                        <th class="text-center">Existencias</th>
                        <th class="text-center">Plano 2D</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($locations as $location)
                        @php
                            $unidadesDirectas = (int) $location->stocks->sum('cantidad');
                            $productosDistintos = $location->stocks->count();
                        @endphp
                        <tr>
                            <td class="font-monospace fw-bold">{{ $location->code }}</td>
                            <td>
                                <strong>{{ $location->name }}</strong>
                                @if($location->description)
                                    <br><small class="text-muted">{{ Str::limit($location->description, 50) }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-info text-dark">{{ $location->tipo_etiqueta }}</span>
                            </td>
                            <td>{{ $location->parentLocation ? $location->parentLocation->name : 'Principal' }}</td>
                            <td class="text-center">
                                @if($unidadesDirectas > 0)
                                    <span class="badge bg-success">{{ $unidadesDirectas }} uds ({{ $productosDistintos }})</span>
                                @else
                                    <span class="text-muted small">0 uds</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($location->grid_row && $location->grid_column)
                                    <span class="badge bg-light text-dark border">F{{ $location->grid_row }} · C{{ $location->grid_column }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if($location->is_active)
                                    <span class="badge bg-success">Activo</span>
                                @else
                                    <span class="badge bg-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                @if(Auth::user()?->tienePermiso('locations.ver'))
                                    <a href="{{ route('locations.show', $location->id) }}" class="btn btn-sm btn-accion-ver">Ver</a>
                                @endif
                                @if(Auth::user()?->tienePermiso('locations.editar'))
                                    <a href="{{ route('locations.edit', $location->id) }}" class="btn btn-sm btn-accion-editar">Editar</a>
                                    <form action="{{ route('locations.estado', $location->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $location->is_active ? 'btn-warning' : 'btn-info' }}">
                                            {{ $location->is_active ? 'Inactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @endif
                                @if(Auth::user()?->tienePermiso('locations.eliminar'))
                                    <form action="{{ route('locations.destroy', $location->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro de que deseas eliminar esta ubicación?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-accion-eliminar">Eliminar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No se encontraron ubicaciones registradas.
                                @if(request()->hasAny(['buscar', 'search', 'tipo', 'type', 'estado', 'status']))
                                    <br><a href="{{ route('locations.index') }}" class="btn btn-sm btn-link mt-1">Limpiar filtros</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">
    {{ $locations->links() }}
</div>
@endsection
