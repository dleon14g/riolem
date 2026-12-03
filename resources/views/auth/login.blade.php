@extends('layouts.app')

@section('titulo', 'Ingresar')

@section('contenido')
<div class="row justify-content-center mt-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="text-center mb-4">
            <img src="{{ asset('img/riolem-logo.svg') }}" alt="Riolem" height="84" class="mb-2">
            <h1 class="h3 fw-bold" style="color:#0e4240;">Riolem</h1>
            <p class="text-secondary mb-0">Gestión del taller textil</p>
        </div>
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h5 mb-3">Ingresar al sistema</h2>

                <form method="POST" action="{{ route('login.intentar') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               required autofocus autocomplete="username">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               required autocomplete="current-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="recordarme" name="recordarme" value="1">
                        <label class="form-check-label" for="recordarme">Mantener la sesión iniciada</label>
                    </div>

                    <button type="submit" class="btn btn-riolem w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Ingresar
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('password.request') }}" class="small text-decoration-none">¿Olvidaste tu contraseña?</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
