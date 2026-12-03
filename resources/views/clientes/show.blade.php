@extends('layouts.app')

@section('titulo', $cliente->nombreCompleto())

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">Clientes</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $cliente->nombreCompleto() }}</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <h1 class="h5 mb-0">{{ $cliente->nombreCompleto() }}</h1>
            <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil me-1"></i>Modificar
            </a>
        </div>

        <dl class="row mb-0">
            <dt class="col-sm-3">Teléfono</dt>
            <dd class="col-sm-9">{{ $cliente->telefono ?: '—' }}</dd>

            <dt class="col-sm-3">Dirección</dt>
            <dd class="col-sm-9">{{ $cliente->direccion ?: '—' }}</dd>

            <dt class="col-sm-3">Observaciones</dt>
            <dd class="col-sm-9">{{ $cliente->observaciones ?: '—' }}</dd>

            <dt class="col-sm-3">Registrado</dt>
            <dd class="col-sm-9">{{ $cliente->created_at->format('d/m/Y H:i') }}</dd>
        </dl>

        <h2 class="h6 mt-4 mb-2">Pedidos del cliente</h2>
        @forelse($cliente->pedidos as $pedido)
            <div class="d-flex flex-wrap justify-content-between align-items-center border rounded px-3 py-2 mb-2">
                <div>
                    <a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">Pedido #{{ $pedido->id }}</a>
                    <span class="text-secondary small ms-2">entrega {{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}</span>
                </div>
                <div>
                    <span class="badge {{ $pedido->badgeEstado() }}">{{ $pedido->etiquetaEstado() }}</span>
                    @if($pedido->estaDemorado())
                        <span class="badge text-bg-danger">Demorado</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-secondary small mb-0">Este cliente todavía no tiene pedidos registrados.</p>
        @endforelse
    </div>
</div>
@endsection
