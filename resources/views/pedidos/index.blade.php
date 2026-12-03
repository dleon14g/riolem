@extends('layouts.app')

@section('titulo', 'Pedidos')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Pedidos</h1>
    @if(auth()->user()->esAdministrador() || auth()->user()->esResponsable())
    <div class="d-flex gap-2">
        <a href="{{ route('tiposPrenda.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-tags me-1"></i>Tipos de prenda
        </a>
        <a href="{{ route('pedidos.create') }}" class="btn btn-riolem btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo pedido
        </a>
    </div>
    @endif
</div>

<form method="GET" action="{{ route('pedidos.index') }}" class="card shadow-sm border-0 mb-3" role="search">
    <div class="card-body py-3">
        <div class="row g-2">
            <div class="col-12 col-md-4">
                <label for="q" class="form-label small text-secondary mb-1">Cliente o Nº de pedido</label>
                <input type="search" id="q" name="q" value="{{ $busqueda }}" class="form-control form-control-sm"
                       placeholder="Buscar…">
            </div>
            <div class="col-6 col-md-3">
                <label for="estado" class="form-label small text-secondary mb-1">Estado</label>
                <select id="estado" name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="demorados" @selected($estado === 'demorados')>⚠ Demorados</option>
                    @foreach($estados as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($estado === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="desde" class="form-label small text-secondary mb-1">Entrega desde</label>
                <input type="date" id="desde" name="desde" value="{{ $desde }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label for="hasta" class="form-label small text-secondary mb-1">Entrega hasta</label>
                <input type="date" id="hasta" name="hasta" value="{{ $hasta }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-1 d-flex align-items-end">
                <button class="btn btn-outline-secondary btn-sm w-100" type="submit"><i class="bi bi-search"></i></button>
            </div>
        </div>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="d-none d-md-table-cell">Prendas</th>
                    <th scope="col">Entrega</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pedidos as $pedido)
                <tr @class(['table-danger' => $pedido->estaDemorado()])>
                    <td><a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a></td>
                    <td>
                        {{ $pedido->cliente->nombreCompleto() }}
                        <div class="d-md-none text-secondary small">
                            {{ $pedido->items->count() }} línea(s), {{ $pedido->cantidadTotal() }} prenda(s)
                        </div>
                    </td>
                    <td class="d-none d-md-table-cell small">
                        {{ $pedido->items->take(2)->map(fn ($i) => $i->descripcion())->implode(' · ') }}
                        @if($pedido->items->count() > 2)
                            <span class="text-secondary">y {{ $pedido->items->count() - 2 }} más…</span>
                        @endif
                    </td>
                    <td>
                        {{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}
                        @if($pedido->estaDemorado())
                            <span class="badge text-bg-danger ms-1">Demorado</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $pedido->badgeEstado() }}">{{ $pedido->etiquetaEstado() }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-outline-secondary btn-sm" title="Ver detalle">
                            <i class="bi bi-eye"></i>
                        </a>
                        @if($pedido->estaAbierto() && (auth()->user()->esAdministrador() || auth()->user()->esResponsable()))
                        <a href="{{ route('pedidos.edit', $pedido) }}" class="btn btn-outline-secondary btn-sm" title="Modificar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-secondary py-4">
                        @if($busqueda !== '' || $estado !== '' || $desde !== '' || $hasta !== '')
                            No se encontraron pedidos con los filtros aplicados.
                        @else
                            Todavía no hay pedidos registrados.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $pedidos->links('pagination::bootstrap-5') }}
</div>
@endsection
