@extends('layouts.app')

@section('titulo', 'Mi perfil')

@section('contenido')
<h1 class="h4 mb-3">Mi perfil</h1>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-person me-2"></i>Mis datos</h2>
                <dl class="row mb-0">
                    <dt class="col-5">Nombre</dt>
                    <dd class="col-7">{{ $usuario->nombreCompleto() }}</dd>

                    <dt class="col-5">Correo</dt>
                    <dd class="col-7 text-break">{{ $usuario->email }}</dd>

                    <dt class="col-5">Rol</dt>
                    <dd class="col-7"><span class="badge text-bg-secondary">{{ $usuario->etiquetaRol() }}</span></dd>

                    <dt class="col-5">Usuario desde</dt>
                    <dd class="col-7">{{ $usuario->created_at?->format('d/m/Y') }}</dd>
                </dl>
                <p class="text-secondary small mt-3 mb-0">
                    Para cambiar tu nombre, correo o rol, pedíselo a un administrador.
                </p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-key me-2"></i>Cambiar contraseña</h2>

                <form method="POST" action="{{ route('perfil.contrasena') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="contrasena_actual" class="form-label">Contraseña actual</label>
                        <input type="password" id="contrasena_actual" name="contrasena_actual"
                               class="form-control @error('contrasena_actual') is-invalid @enderror"
                               required autocomplete="current-password">
                        @error('contrasena_actual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label">Nueva contraseña</label>
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   required autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Al menos 8 caracteres.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="password_confirmation" class="form-label">Confirmar nueva contraseña</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                   class="form-control" required autocomplete="new-password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-riolem mt-4">
                        <i class="bi bi-check-lg me-1"></i>Cambiar contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
