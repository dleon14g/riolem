@extends('layouts.app')

@section('titulo', 'Clientes')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Clientes</h1>
    <a href="{{ route('clientes.create') }}" class="btn btn-riolem btn-sm">
        <i class="bi bi-person-plus me-1"></i>Nuevo cliente
    </a>
</div>

<form method="GET" action="{{ route('clientes.index') }}" class="mb-3" role="search">
    <div class="input-group">
        <input type="search" name="q" value="{{ $busqueda }}" class="form-control"
               placeholder="Buscar por nombre, apellido o teléfono" aria-label="Buscar clientes">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="d-none d-md-table-cell">Teléfono</th>
                    <th scope="col" class="d-none d-lg-table-cell">Dirección</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clientes as $cliente)
                <tr>
                    <td>
                        <a href="{{ route('clientes.show', $cliente) }}" class="text-decoration-none">
                            {{ $cliente->nombreCompleto() }}
                        </a>
                        <div class="d-md-none text-secondary small">{{ $cliente->telefono }}</div>
                    </td>
                    <td class="d-none d-md-table-cell">{{ $cliente->telefono ?: '—' }}</td>
                    <td class="d-none d-lg-table-cell">{{ $cliente->direccion ?: '—' }}</td>
                    <td class="text-end">
                        <a href="{{ route('clientes.show', $cliente) }}" class="btn btn-outline-secondary btn-sm"
                           title="Ver detalle"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-outline-secondary btn-sm"
                           title="Modificar"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-secondary py-4">
                        @if($busqueda !== '')
                            No se encontraron clientes para "{{ $busqueda }}".
                        @else
                            Todavía no hay clientes registrados.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $clientes->links('pagination::bootstrap-5') }}
</div>
@endsection
