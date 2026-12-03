@extends('layouts.app')

@section('titulo', 'Roles y permisos')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Roles y permisos</h1>
    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-people me-1"></i>Ver usuarios
    </a>
</div>

{{-- Usuarios activos por rol --}}
<div class="row g-2 mb-3">
    @foreach($roles as $valor => $etiqueta)
    <div class="col-12 col-sm-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 px-3">
                <div class="fs-3 fw-bold lh-1">{{ $cantidadPorRol[$valor] ?? 0 }}</div>
                <div class="small text-secondary mt-1">{{ $etiqueta }} (activos)</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3">
    {{-- Matriz de permisos --}}
    <div class="col-12 col-xl-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-1">Qué puede hacer cada rol</h2>
                <p class="small text-secondary mb-3">Los roles son fijos y están definidos en la especificación del sistema.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Función</th>
                                @foreach($roles as $etiqueta)
                                    <th scope="col" class="text-center small">{{ $etiqueta }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permisos as $funcion => $rolesPermitidos)
                            <tr>
                                <td class="small">{{ $funcion }}</td>
                                @foreach($roles as $valor => $etiqueta)
                                <td class="text-center">
                                    @if(in_array($valor, $rolesPermitidos, true))
                                        <i class="bi bi-check-circle-fill text-success" title="Permitido"></i>
                                        <span class="visually-hidden">Permitido</span>
                                    @else
                                        <i class="bi bi-dash text-secondary" title="Sin acceso"></i>
                                        <span class="visually-hidden">Sin acceso</span>
                                    @endif
                                </td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Asignación de roles --}}
    <div class="col-12 col-xl-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-1">Asignar roles</h2>
                <p class="small text-secondary mb-3">
                    Siempre tiene que quedar al menos un administrador activo, y nadie puede cambiar su propio rol.
                </p>

                @foreach($usuarios as $usuario)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                    <div>
                        <div class="fw-semibold">
                            {{ $usuario->nombreCompleto() }}
                            @if($usuario->is(auth()->user()))
                                <span class="badge text-bg-light border">Vos</span>
                            @endif
                            @unless($usuario->activo)
                                <span class="badge text-bg-danger">Inactivo</span>
                            @endunless
                        </div>
                        <div class="small text-secondary">{{ $usuario->email }}</div>
                    </div>

                    @if($usuario->is(auth()->user()))
                        <span class="badge text-bg-secondary">{{ $usuario->etiquetaRol() }}</span>
                    @else
                    <form method="POST" action="{{ route('usuarios.cambiarRol', $usuario) }}" class="d-flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="rol" class="form-select form-select-sm" aria-label="Rol de {{ $usuario->nombreCompleto() }}">
                            @foreach($roles as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected($usuario->rol === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-secondary btn-sm" title="Guardar rol">
                            <i class="bi bi-check-lg"></i>
                        </button>
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
