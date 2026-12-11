@extends('layouts.app')

@section('content')
{{-- RF-019: Historial de traslados entre ubicaciones --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="mb-0">Historial de Traslados</h1>
    <div class="d-flex gap-2">
        @if(Auth::user()?->tienePermiso('locations.plano'))
            <a href="{{ route('locations.plano') }}" class="btn btn-secondary">Ver Plano 2D</a>
        @endif
        @if(Auth::user()?->tienePermiso('traslados.crear'))
            <a href="{{ route('traslados.create') }}" class="btn btn-primary">+ Nuevo Traslado</a>
        @endif
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('traslados.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold">Buscar por Código, Producto o Nota:</label>
                    <input type="text" name="buscar" class="form-control" value="{{ request('buscar') }}" placeholder="Ej: TR- o Multímetro">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold">Origen:</label>
                    <select name="origen_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach($ubicaciones as $ub)
                            <option value="{{ $ub->id }}" {{ request('origen_id') == $ub->id ? 'selected' : '' }}>
                                [{{ $ub->code }}] {{ $ub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold">Destino:</label>
                    <select name="destino_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach($ubicaciones as $ub)
                            <option value="{{ $ub->id }}" {{ request('destino_id') == $ub->id ? 'selected' : '' }}>
                                [{{ $ub->code }}] {{ $ub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">Filtrar</button>
                    @if(request()->hasAny(['buscar', 'origen_id', 'destino_id']))
                        <a href="{{ route('traslados.index') }}" class="btn btn-outline-secondary flex-fill">Limpiar</a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: #39A900; color: #fff;">
                    <tr>
                        <th class="ps-3">Código</th>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Origen</th>
                        <th>Destino</th>
                        <th class="text-center">Cantidad</th>
                        <th>Responsable</th>
                        <th class="pe-3">Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($traslados as $t)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">{{ $t->codigo }}</td>
                            <td class="small">{{ $t->created_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                <strong>{{ $t->producto->nombre ?? '—' }}</strong>
                                <br><small class="text-muted font-monospace">{{ $t->producto->codigo ?? '' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">[{{ $t->origen->code ?? '—' }}] {{ $t->origen->name ?? '' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-info text-dark">[{{ $t->destino->code ?? '—' }}] {{ $t->destino->name ?? '' }}</span>
                            </td>
                            <td class="text-center fw-bold">{{ $t->cantidad }}</td>
                            <td>{{ $t->usuario->name ?? '—' }}</td>
                            <td class="pe-3 small text-muted">{{ $t->observaciones ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No hay traslados registrados aún.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">
    {{ $traslados->links() }}
</div>
@endsection
