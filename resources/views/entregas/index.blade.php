@extends('layouts.app')

@section('titulo', 'Entregas')

@section('contenido')
<h1 class="h4 mb-3">Entregas</h1>

<form method="GET" action="{{ route('entregas.index') }}" class="mb-3" role="search">
    <input type="hidden" name="solapa" value="{{ $solapa }}">
    <div class="input-group">
        <input type="search" name="q" value="{{ $busqueda }}" class="form-control"
               placeholder="Buscar por cliente o Nº de pedido" aria-label="Buscar entregas">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </div>
</form>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a @class(['nav-link', 'active' => $solapa === 'pendientes']) href="{{ route('entregas.index', ['q' => $busqueda]) }}">
            Pendientes de entrega <span class="badge text-bg-secondary ms-1">{{ $pendientes->count() }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a @class(['nav-link', 'active' => $solapa === 'entregados']) href="{{ route('entregas.index', ['solapa' => 'entregados', 'q' => $busqueda]) }}">
            Entregados
        </a>
    </li>
</ul>

@if($solapa === 'pendientes')
<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="d-none d-md-table-cell">Prendas</th>
                    <th scope="col">Fecha estimada</th>
                    <th scope="col" class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendientes as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a></td>
                    <td>{{ $pedido->cliente->nombreCompleto() }}</td>
                    <td class="d-none d-md-table-cell small">
                        {{ $pedido->items->take(2)->map(fn ($i) => $i->descripcion())->implode(' · ') }}
                        @if($pedido->items->count() > 2)<span class="text-secondary">y {{ $pedido->items->count() - 2 }} más…</span>@endif
                    </td>
                    <td>{{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('entregas.registrar', $pedido) }}" class="d-inline"
                              onsubmit="return confirm('¿Confirmás registrar la entrega del pedido #{{ $pedido->id }} a {{ $pedido->cliente->nombreCompleto() }}?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-riolem btn-sm">
                                <i class="bi bi-bag-check me-1"></i>Registrar entrega
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">No hay pedidos finalizados pendientes de entrega.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@else
<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Cliente</th>
                    <th scope="col" class="d-none d-md-table-cell">Prendas</th>
                    <th scope="col">Fecha estimada</th>
                    <th scope="col">Entregado el</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entregados as $pedido)
                <tr>
                    <td><a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a></td>
                    <td>{{ $pedido->cliente->nombreCompleto() }}</td>
                    <td class="d-none d-md-table-cell small">
                        {{ $pedido->items->take(2)->map(fn ($i) => $i->descripcion())->implode(' · ') }}
                        @if($pedido->items->count() > 2)<span class="text-secondary">y {{ $pedido->items->count() - 2 }} más…</span>@endif
                    </td>
                    <td>{{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}</td>
                    <td><span class="badge text-bg-success">{{ $pedido->fecha_entrega?->format('d/m/Y') }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">Todavía no hay pedidos entregados.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $entregados->links('pagination::bootstrap-5') }}
</div>
@endif
@endsection
