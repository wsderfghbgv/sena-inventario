@extends('layouts.app')

@section('content')
{{-- RF-013: Registrar ubicación física jerárquica --}}
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="fw-bold mb-0">Registrar Nueva Ubicación</h3>
                    <a href="{{ route('locations.index') }}" class="btn btn-secondary btn-sm">Volver</a>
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

                <form action="{{ route('locations.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="code" class="form-label">Código Único:</label>
                        <input type="text" name="code" id="code" class="form-control sin-espacios @error('code') is-invalid @enderror"
                               value="{{ old('code') }}" placeholder="Ej: B1-Z2-E3" required>
                        <small class="text-muted">Identificador único sin espacios.</small>
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre:</label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" placeholder="Ej: Estante Principal A" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="type" class="form-label">Tipo de Ubicación:</label>
                            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="">Seleccione un tipo</option>
                                @foreach($tipos as $valor => $etiqueta)
                                    <option value="{{ $valor }}" {{ old('type') == $valor ? 'selected' : '' }}>
                                        {{ $etiqueta }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="is_active" class="form-label">Estado:</label>
                            <select name="is_active" id="is_active" class="form-select">
                                <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="parent_id" class="form-label">Pertenece a (Jerarquía - Opcional):</label>
                        <select name="parent_id" id="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                            <option value="">Ninguna (Bodega / Ubicación principal)</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('parent_id') == $loc->id ? 'selected' : '' }}>
                                    [{{ $loc->tipo_etiqueta }}] {{ $loc->name }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="grid_row" class="form-label">Fila en Plano 2D (Opcional):</label>
                            <input type="number" name="grid_row" id="grid_row" min="1" max="50"
                                   class="form-control @error('grid_row') is-invalid @enderror"
                                   value="{{ old('grid_row') }}" placeholder="Ej: 1">
                            @error('grid_row')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="grid_column" class="form-label">Columna en Plano 2D (Opcional):</label>
                            <input type="number" name="grid_column" id="grid_column" min="1" max="50"
                                   class="form-control @error('grid_column') is-invalid @enderror"
                                   value="{{ old('grid_column') }}" placeholder="Ej: 2">
                            @error('grid_column')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Descripción (Opcional):</label>
                        <textarea name="description" id="description" class="form-control" rows="2"
                                  placeholder="Ej: Estante metálico de 4 niveles en zona norte...">{{ old('description') }}</textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Guardar ubicación</button>
                        <a href="{{ route('locations.index') }}" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
