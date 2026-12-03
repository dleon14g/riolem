@extends('layouts.app')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
<div class="row justify-content-center mt-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="text-center mb-4">
            <img src="{{ asset('img/riolem-logo.svg') }}" alt="Riolem" height="64" class="mb-2">
            <h1 class="h4 fw-bold" style="color:#0e4240;">Recuperar contraseña</h1>
        </div>
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <p class="text-secondary small">
                    Ingresá el correo electrónico de tu usuario y te enviamos un enlace para elegir una contraseña nueva.
                </p>

                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               required autofocus autocomplete="username">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-riolem w-100">
                        <i class="bi bi-envelope me-1"></i>Enviar enlace
                    </button>
                </form>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Volver al ingreso
            </a>
        </div>
    </div>
</div>
@endsection
