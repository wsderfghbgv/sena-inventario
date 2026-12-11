@extends('layouts.app')

@section('content')
{{-- RF-019: Registrar traslado de existencias entre ubicaciones --}}
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 class="fw-bold mb-0">Trasladar Existencias</h3>
                        <p class="text-muted small mb-0">Mueve unidades entre ubicaciones activas conservando el stock global del inventario.</p>
                    </div>
                    <a href="{{ route('traslados.index') }}" class="btn btn-secondary btn-sm">Historial</a>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('traslados.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="origen_id" class="form-label">Ubicación de Origen:</label>
                            <select name="origen_id" id="origen_id" class="form-select @error('origen_id') is-invalid @enderror" required>
                                <option value="">Seleccione ubicación origen</option>
                                @foreach($ubicaciones as $ub)
                                    <option value="{{ $ub->id }}"
                                        {{ old('origen_id', $origenSeleccionado) == $ub->id ? 'selected' : '' }}>
                                        [{{ $ub->code }}] {{ $ub->name }} ({{ $ub->tipo_etiqueta }})
                                    </option>
                                @endforeach
                            </select>
                            @error('origen_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="destino_id" class="form-label">Ubicación de Destino:</label>
                            <select name="destino_id" id="destino_id" class="form-select @error('destino_id') is-invalid @enderror" required>
                                <option value="">Seleccione ubicación destino</option>
                                @foreach($ubicaciones as $ub)
                                    <option value="{{ $ub->id }}"
                                        {{ old('destino_id') == $ub->id ? 'selected' : '' }}>
                                        [{{ $ub->code }}] {{ $ub->name }} ({{ $ub->tipo_etiqueta }})
                                    </option>
                                @endforeach
                            </select>
                            @error('destino_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="producto_id" class="form-label">Producto disponible en origen:</label>
                            <select name="producto_id" id="producto_id" class="form-select @error('producto_id') is-invalid @enderror" required>
                                <option value="">Seleccione primero la ubicación de origen</option>
                            </select>
                            <small class="text-muted" id="stockDisponibleTexto">Seleccione un producto para ver la cantidad disponible en origen.</small>
                            @error('producto_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="cantidad" class="form-label">Cantidad a trasladar:</label>
                            <input type="number" name="cantidad" id="cantidad" min="1" step="1"
                                   class="form-control @error('cantidad') is-invalid @enderror"
                                   value="{{ old('cantidad') }}" placeholder="Ej: 5" required>
                            @error('cantidad')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="observaciones" class="form-label">Observaciones / Motivo (Opcional):</label>
                        <textarea name="observaciones" id="observaciones" class="form-control" rows="2"
                                  placeholder="Ej: Reubicación por reorganización de estante A...">{{ old('observaciones') }}</textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Confirmar Traslado</button>
                        <a href="{{ route('locations.plano') }}" class="btn btn-secondary">Ir al Plano 2D</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const INVENTARIO_POR_ORIGEN = @json($inventarioPorOrigen);
const PRODUCTO_ANTERIOR = @json(old('producto_id', $productoSeleccionado));

document.addEventListener('DOMContentLoaded', function () {
    const origenSelect = document.getElementById('origen_id');
    const productoSelect = document.getElementById('producto_id');
    const cantidadInput = document.getElementById('cantidad');
    const stockTexto = document.getElementById('stockDisponibleTexto');

    function actualizarProductosOrigen(preservarSeleccion) {
        const origenId = origenSelect.value;
        const items = INVENTARIO_POR_ORIGEN[origenId] || [];

        productoSelect.innerHTML = '';

        if (!origenId) {
            productoSelect.innerHTML = '<option value="">Seleccione primero la ubicación de origen</option>';
            stockTexto.textContent = 'Seleccione un origen para ver productos con existencias.';
            cantidadInput.removeAttribute('max');
            return;
        }

        if (items.length === 0) {
            productoSelect.innerHTML = '<option value="">Esta ubicación no tiene existencias disponibles</option>';
            stockTexto.textContent = 'La ubicación seleccionada no tiene unidades disponibles para trasladar.';
            cantidadInput.removeAttribute('max');
            return;
        }

        const optDefault = document.createElement('option');
        optDefault.value = '';
        optDefault.textContent = 'Seleccione un producto';
        productoSelect.appendChild(optDefault);

        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.producto_id;
            opt.dataset.stock = item.cantidad;
            opt.textContent = `[${item.codigo}] ${item.nombre} — Disponible: ${item.cantidad} (${item.unidad})`;
            if (preservarSeleccion && String(PRODUCTO_ANTERIOR) === String(item.producto_id)) {
                opt.selected = true;
            }
            productoSelect.appendChild(opt);
        });

        actualizarMaximoCantidad();
    }

    function actualizarMaximoCantidad() {
        const seleccionada = productoSelect.options[productoSelect.selectedIndex];
        const stock = seleccionada?.dataset?.stock;

        if (stock) {
            cantidadInput.max = stock;
            stockTexto.textContent = `Stock disponible en origen: ${stock} unidad(es).`;
        } else {
            cantidadInput.removeAttribute('max');
            stockTexto.textContent = 'Seleccione un producto para ver la cantidad disponible en origen.';
        }
    }

    origenSelect.addEventListener('change', () => actualizarProductosOrigen(false));
    productoSelect.addEventListener('change', actualizarMaximoCantidad);

    actualizarProductosOrigen(true);
});
</script>
@endsection
