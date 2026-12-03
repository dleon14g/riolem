@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Usuarios</h1>
    <a href="{{ route('usuarios.create') }}" class="btn btn-riolem btn-sm">
        <i class="bi bi-person-plus me-1"></i>Nuevo usuario
    </a>
</div>

<form method="GET" action="{{ route('usuarios.index') }}" class="card shadow-sm border-0 mb-3" role="search">
    <div class="card-body py-3">
        <div class="row g-2">
            <div class="col-12 col-md-6">
                <label for="q" class="form-label small text-secondary mb-1">Nombre, apellido o correo</label>
                <input type="search" id="q" name="q" value="{{ $busqueda }}" class="form-control form-control-sm"
                       placeholder="Buscar…">
            </div>
            <div class="col-6 col-md-2">
                <label for="rol" class="form-label small text-secondary mb-1">Rol</label>
                <select id="rol" name="rol" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach($roles as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($rol === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="estado" class="form-label small text-secondary mb-1">Estado</label>
                <select id="estado" name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="activos" @selected($estado === 'activos')>Activos</option>
                    <option value="inactivos" @selected($estado === 'inactivos')>Inactivos</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                <button class="btn btn-riolem btn-sm flex-grow-1" type="submit"><i class="bi bi-search"></i></button>
                <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary btn-sm" title="Roles y permisos">
                    <i class="bi bi-shield-lock"></i>
                </a>
            </div>
        </div>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col" class="d-none d-md-table-cell">Correo</th>
                    <th scope="col">Rol</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $usuario)
                <tr>
                    <td>
                        {{ $usuario->nombreCompleto() }}
                        <div class="d-md-none text-secondary small">{{ $usuario->email }}</div>
                    </td>
                    <td class="d-none d-md-table-cell">{{ $usuario->email }}</td>
                    <td><span class="badge text-bg-secondary">{{ $usuario->etiquetaRol() }}</span></td>
                    <td>
                        @if($usuario->activo)
                            <span class="badge text-bg-success">Activo</span>
                        @else
                            <span class="badge text-bg-danger">Inactivo</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-outline-secondary btn-sm"
                           title="Modificar"><i class="bi bi-pencil"></i></a>
                        @unless($usuario->is(auth()->user()))
                        <form method="POST" action="{{ route('usuarios.alternarActivo', $usuario) }}" class="d-inline"
                              onsubmit="return confirm('¿Confirmás {{ $usuario->activo ? 'desactivar' : 'activar' }} a {{ $usuario->nombreCompleto() }}?');">
                            @csrf
                            @method('PATCH')
                            @if($usuario->activo)
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Desactivar">
                                    <i class="bi bi-person-x"></i>
                                </button>
                            @else
                                <button type="submit" class="btn btn-outline-success btn-sm" title="Activar">
                                    <i class="bi bi-person-check"></i>
                                </button>
                            @endif
                        </form>
                        @endunless
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">No se encontraron usuarios.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $usuarios->links('pagination::bootstrap-5') }}
</div>
@endsection
