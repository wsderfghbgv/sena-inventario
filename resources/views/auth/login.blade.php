@extends('layouts.app')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center mb-3">
                        <img src="{{ asset('images/logo-sena.png') }}" alt="Logo SENA" style="width: 90px; height: 90px; object-fit: contain;">
                    </div>
                    <h3 class="fw-bold mb-1" style="color: #39A900;">Iniciar Sesión</h3>
                    <p class="text-muted small">Sistema de Gestión de Inventario SENA / SENNOVA</p>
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

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-bold">Correo Institucional:</label>
                        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" 
                               value="{{ old('email') }}" placeholder="ejemplo@sena.edu.co" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-bold">Contraseña:</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" 
                               placeholder="••••••••" required>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input">
                        <label class="form-check-label small text-muted" for="remember">Recordar mi sesión</label>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">Ingresar al Sistema</button>
                    </div>
                </form>
            </div>
            <div class="card-footer bg-white border-0 text-center py-3">
                <small class="text-muted">Centro de Formación SENNOVA &bull; Gestión Segura</small>
            </div>
        </div>
    </div>
</div>
@endsection
