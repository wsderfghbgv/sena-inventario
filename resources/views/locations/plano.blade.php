@extends('layouts.app')

@section('content')
{{-- RF-018: Plano interactivo 2D con CSS Grid, zonas y estantes clicables con productos --}}
<style>
    .plano-grid-wrapper {
        overflow-x: auto;
        padding-bottom: 6px;
    }
    .plano-css-grid {
        display: grid;
        gap: 12px;
        min-width: 680px;
    }
    .plano-celda-vacia {
        border: 1.5px dashed #d5e6e8;
        border-radius: 12px;
        min-height: 110px;
        background-color: #fafefe;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #9cb3b6;
        font-size: 0.78rem;
    }
    .plano-nodo {
        border-radius: 12px;
        padding: 10px 12px;
        cursor: pointer;
        transition: all 0.18s ease;
        border: 2px solid transparent;
        text-align: left;
        width: 100%;
        min-height: 110px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .plano-nodo:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    }
    .plano-nodo.con-stock {
        background-color: #ebf8ec;
        border-color: #4DB848;
        color: #1f4d1d;
    }
    .plano-nodo.sin-stock {
        background-color: #eefafb;
        border-color: #2BBFCC;
        color: #155c63;
    }
    .plano-nodo.inactiva {
        background-color: #f1f3f5;
        border-color: #adb5bd;
        color: #6c757d;
        opacity: 0.8;
    }
    .plano-nodo.seleccionada {
        box-shadow: 0 0 0 3px rgba(57, 169, 0, 0.35), 0 8px 20px rgba(0, 0, 0, 0.12);
        border-color: #2e8600;
    }
    .plano-nodo.resaltada {
        outline: 3px solid #f0a500;
    }
    .plano-nodo.atenuada {
        opacity: 0.35;
    }
    .plano-leyenda-punto {
        width: 14px;
        height: 14px;
        border-radius: 4px;
        display: inline-block;
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="mb-0">Plano Interactivo 2D</h1>
        <p class="text-muted small mb-0">Haz clic sobre cualquier zona, estante o ubicación para consultar sus existencias.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('locations.index') }}" class="btn btn-secondary">Listado de Ubicaciones</a>
        @if(Auth::user()?->tienePermiso('traslados.crear'))
            <a href="{{ route('traslados.create') }}" class="btn btn-primary">Trasladar Existencias</a>
        @endif
    </div>
</div>

<!-- Filtros y Leyenda -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('locations.plano') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">Filtrar por Bodega / Zona / Contenedor:</label>
                <select name="bodega_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Todas las ubicaciones</option>
                    @foreach($contenedores as $cont)
                        <option value="{{ $cont->id }}" {{ $bodegaId == $cont->id ? 'selected' : '' }}>
                            [{{ $cont->tipo_etiqueta }}] {{ $cont->name }} ({{ $cont->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">Resaltar ubicación o producto:</label>
                <input type="text" id="planoBuscar" name="buscar" class="form-control"
                       value="{{ $buscar }}" placeholder="Ej: E1, B1-Z1 o Multímetro">
            </div>

            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Aplicar</button>
                @if($bodegaId || $buscar)
                    <a href="{{ route('locations.plano') }}" class="btn btn-outline-secondary flex-fill">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small text-muted">
            <span class="d-flex align-items-center gap-1">
                <span class="plano-leyenda-punto" style="background:#ebf8ec; border:1px solid #4DB848;"></span> Activa con existencias
            </span>
            <span class="d-flex align-items-center gap-1">
                <span class="plano-leyenda-punto" style="background:#eefafb; border:1px solid #2BBFCC;"></span> Activa sin existencias
            </span>
            <span class="d-flex align-items-center gap-1">
                <span class="plano-leyenda-punto" style="background:#f1f3f5; border:1px solid #adb5bd;"></span> Inactiva
            </span>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Cuadrícula 2D -->
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">Distribución Espacial 2D ({{ $maxRow }} filas × {{ $maxCol }} columnas)</h5>
                <span class="badge bg-light text-dark border">{{ $conCoordenadas->count() }} ubicadas en cuadrícula</span>
            </div>
            <div class="card-body">
                @if($conCoordenadas->isEmpty())
                    <div class="alert alert-info mb-0 small">
                        Aún no hay ubicaciones con coordenadas (Fila y Columna) asignadas. Edita una ubicación o crea una nueva indicando su fila y columna para visualizarla en la cuadrícula 2D.
                    </div>
                @else
                    <div class="plano-grid-wrapper">
                        <div class="plano-css-grid" style="grid-template-columns: repeat({{ $maxCol }}, minmax(135px, 1fr));">
                            @for($r = 1; $r <= $maxRow; $r++)
                                @for($c = 1; $c <= $maxCol; $c++)
                                    @php
                                        $nodosCelda = $celdas["{$r}-{$c}"] ?? [];
                                    @endphp
                                    @if(empty($nodosCelda))
                                        <div class="plano-celda-vacia">
                                            F{{ $r }} · C{{ $c }}
                                        </div>
                                    @else
                                        <div class="d-flex flex-column gap-2">
                                            @foreach($nodosCelda as $nodo)
                                                @php
                                                    $info = $mapaUbicaciones[$nodo->id];
                                                    $claseEstado = !$nodo->is_active
                                                        ? 'inactiva'
                                                        : ($info['total_unidades_totales'] > 0 ? 'con-stock' : 'sin-stock');
                                                @endphp
                                                <button type="button"
                                                        class="plano-nodo {{ $claseEstado }}"
                                                        data-location-id="{{ $nodo->id }}"
                                                        onclick="seleccionarUbicacion({{ $nodo->id }})">
                                                    <div class="d-flex justify-content-between align-items-start w-100 gap-1">
                                                        <span class="badge bg-dark bg-opacity-75 small">{{ $nodo->tipo_etiqueta }}</span>
                                                        <span class="small font-monospace text-muted">F{{ $r }}·C{{ $c }}</span>
                                                    </div>
                                                    <div class="my-1">
                                                        <div class="fw-bold text-truncate" title="{{ $nodo->name }}">{{ $nodo->name }}</div>
                                                        <div class="small font-monospace">{{ $nodo->code }}</div>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center w-100 small">
                                                        <span class="fw-semibold">{{ $info['total_unidades_totales'] }} uds</span>
                                                        <span>{{ $nodo->is_active ? 'Activa' : 'Inactiva' }}</span>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                @endfor
                            @endfor
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if($sinCoordenadas->isNotEmpty())
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">Ubicaciones registradas sin coordenada 2D</h6>
                    <span class="badge bg-secondary">{{ $sinCoordenadas->count() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($sinCoordenadas as $nodo)
                            @php
                                $info = $mapaUbicaciones[$nodo->id];
                                $claseEstado = !$nodo->is_active
                                    ? 'inactiva'
                                    : ($info['total_unidades_totales'] > 0 ? 'con-stock' : 'sin-stock');
                            @endphp
                            <div class="col-sm-6 col-md-4">
                                <button type="button"
                                        class="plano-nodo {{ $claseEstado }}"
                                        style="min-height: 90px;"
                                        data-location-id="{{ $nodo->id }}"
                                        onclick="seleccionarUbicacion({{ $nodo->id }})">
                                    <div class="d-flex justify-content-between w-100">
                                        <span class="badge bg-dark bg-opacity-75">{{ $nodo->tipo_etiqueta }}</span>
                                        <span class="small">{{ $info['total_unidades_totales'] }} uds</span>
                                    </div>
                                    <div class="fw-bold text-truncate mt-1">{{ $nodo->name }}</div>
                                    <div class="small font-monospace">{{ $nodo->code }}</div>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Panel de Detalle Interactivo -->
    <div class="col-lg-4">
        <div class="card shadow-sm sticky-top" style="top: 16px;">
            <div class="card-header bg-white">
                <h5 class="mb-0 fw-bold">Detalle de Ubicación</h5>
            </div>
            <div class="card-body" id="panelDetallePlano">
                <div class="text-center text-muted py-5" id="detalleVacio">
                    <i class="fa-solid fa-map-location-dot fa-2x mb-2" style="color: #2BBFCC;"></i>
                    <p class="mb-0">Selecciona una zona, estante o ubicación en el plano para ver sus productos y acciones.</p>
                </div>

                <div id="detalleContenido" class="d-none">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h5 class="fw-bold mb-0" id="detNombre"></h5>
                            <span class="font-monospace small text-muted" id="detCodigo"></span>
                        </div>
                        <span class="badge" id="detEstadoBadge"></span>
                    </div>

                    <div class="mb-2">
                        <span class="badge bg-info text-dark" id="detTipo"></span>
                        <span class="badge bg-light text-dark border" id="detCoords"></span>
                    </div>

                    <p class="small text-muted mb-2" id="detRuta"></p>
                    <p class="small mb-3" id="detDescripcion"></p>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small">Productos en ubicación:</strong>
                        <span class="badge bg-success" id="detTotalUnidades"></span>
                    </div>

                    <div id="detListaProductos" class="mb-3" style="max-height: 260px; overflow-y: auto;"></div>

                    <div class="d-grid gap-2">
                        <a href="#" id="detBtnVer" class="btn btn-sm btn-accion-ver">Ver ficha completa</a>
                        @if(Auth::user()?->tienePermiso('locations.editar'))
                            <a href="#" id="detBtnEditar" class="btn btn-sm btn-accion-editar">Editar / Asignar coordenada</a>
                        @endif
                        @if(Auth::user()?->tienePermiso('traslados.crear'))
                            <a href="#" id="detBtnTrasladar" class="btn btn-sm btn-info d-none">Trasladar existencias desde aquí</a>
                        @endif
                        <a href="#" id="detBtnEntrada" class="btn btn-sm btn-outline-secondary d-none">Registrar entrada aquí</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const MAPA_UBICACIONES = @json($mapaUbicaciones);

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function seleccionarUbicacion(id) {
    const info = MAPA_UBICACIONES[id];
    if (!info) return;

    document.querySelectorAll('.plano-nodo').forEach(el => {
        el.classList.toggle('seleccionada', Number(el.dataset.locationId) === Number(id));
    });

    document.getElementById('detalleVacio').classList.add('d-none');
    document.getElementById('detalleContenido').classList.remove('d-none');

    document.getElementById('detNombre').textContent = info.name;
    document.getElementById('detCodigo').textContent = info.code;
    document.getElementById('detTipo').textContent = info.tipo_etiqueta;
    document.getElementById('detCoords').textContent = (info.grid_row && info.grid_column)
        ? `Fila ${info.grid_row} · Col ${info.grid_column}`
        : 'Sin coordenada';
    document.getElementById('detRuta').textContent = `Jerarquía: ${info.ruta}`;
    document.getElementById('detDescripcion').textContent = info.description || 'Sin descripción.';
    document.getElementById('detTotalUnidades').textContent = `${info.total_unidades_totales} uds`;

    const badge = document.getElementById('detEstadoBadge');
    badge.textContent = info.is_active ? 'Activa' : 'Inactiva';
    badge.className = 'badge ' + (info.is_active ? 'bg-success' : 'bg-secondary');

    const lista = document.getElementById('detListaProductos');
    let html = '';

    if (info.productos_directos.length > 0) {
        html += '<ul class="list-group list-group-flush small border rounded mb-2">';
        info.productos_directos.forEach(p => {
            html += `<li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <div>
                            <div class="fw-semibold">${escapeHtml(p.nombre)}</div>
                            <span class="text-muted font-monospace">${escapeHtml(p.codigo)} · ${escapeHtml(p.unidad)}</span>
                        </div>
                        <span class="badge bg-success rounded-pill">${p.cantidad}</span>
                    </li>`;
        });
        html += '</ul>';
    }

    if (info.productos_sububicaciones.length > 0) {
        html += '<div class="small fw-bold text-muted mb-1">En sub-ubicaciones:</div>';
        html += '<ul class="list-group list-group-flush small border rounded">';
        info.productos_sububicaciones.forEach(p => {
            html += `<li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <div>
                            <div class="fw-semibold">${escapeHtml(p.nombre)}</div>
                            <span class="text-muted">${escapeHtml(p.ubicacion_nombre)} (${escapeHtml(p.ubicacion_codigo)})</span>
                        </div>
                        <span class="badge bg-info text-dark rounded-pill">${p.cantidad}</span>
                    </li>`;
        });
        html += '</ul>';
    }

    if (!html) {
        html = '<div class="alert alert-light border small text-muted mb-0">Sin existencias registradas en esta ubicación.</div>';
    }

    lista.innerHTML = html;

    document.getElementById('detBtnVer').href = info.show_url;

    const btnEditar = document.getElementById('detBtnEditar');
    if (btnEditar) btnEditar.href = info.edit_url;

    const btnTrasladar = document.getElementById('detBtnTrasladar');
    if (btnTrasladar) {
        if (info.is_active && info.total_unidades_directas > 0) {
            btnTrasladar.href = info.traslado_url;
            btnTrasladar.classList.remove('d-none');
        } else {
            btnTrasladar.classList.add('d-none');
        }
    }

    const btnEntrada = document.getElementById('detBtnEntrada');
    if (btnEntrada) {
        if (info.is_active) {
            btnEntrada.href = info.entrada_url;
            btnEntrada.classList.remove('d-none');
        } else {
            btnEntrada.classList.add('d-none');
        }
    }
}

function aplicarResaltadoPlano(termino) {
    const q = (termino || '').trim().toLowerCase();
    document.querySelectorAll('.plano-nodo').forEach(el => {
        const info = MAPA_UBICACIONES[el.dataset.locationId];
        if (!q || !info) {
            el.classList.remove('resaltada', 'atenuada');
            return;
        }
        const coincideUbicacion = info.name.toLowerCase().includes(q)
            || info.code.toLowerCase().includes(q)
            || info.tipo_etiqueta.toLowerCase().includes(q);
        const coincideProducto = info.productos_directos.some(p =>
                p.nombre.toLowerCase().includes(q) || p.codigo.toLowerCase().includes(q)
            ) || info.productos_sububicaciones.some(p =>
                p.nombre.toLowerCase().includes(q) || p.codigo.toLowerCase().includes(q)
            );

        if (coincideUbicacion || coincideProducto) {
            el.classList.add('resaltada');
            el.classList.remove('atenuada');
        } else {
            el.classList.remove('resaltada');
            el.classList.add('atenuada');
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const inputBuscar = document.getElementById('planoBuscar');
    if (inputBuscar) {
        aplicarResaltadoPlano(inputBuscar.value);
        inputBuscar.addEventListener('input', function () {
            aplicarResaltadoPlano(this.value);
        });
    }
});
</script>
@endsection
