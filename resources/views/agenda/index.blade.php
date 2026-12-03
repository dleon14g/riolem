@extends('layouts.app')

@section('titulo', 'Agenda del día')

@section('contenido')
<h1 class="h4 mb-1">Agenda del día</h1>
<p class="text-secondary mb-4">{{ today()->locale('es')->translatedFormat('l d \d\e F \d\e Y') }}</p>

<div class="row g-3">
    {{-- Entregas programadas para hoy --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-calendar-check me-2"></i>Con entrega programada para hoy</h2>
                @forelse($programadosHoy as $pedido)
                <div class="d-flex flex-wrap justify-content-between align-items-center border rounded px-3 py-2 mb-2">
                    <div>
                        <a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a>
                        <span class="ms-1">{{ $pedido->cliente->nombreCompleto() }}</span>
                        <div class="text-secondary small">{{ $pedido->items->take(2)->map(fn ($i) => $i->descripcion())->implode(' · ') }}</div>
                    </div>
                    <span class="badge {{ $pedido->badgeEstado() }}">{{ $pedido->etiquetaEstado() }}</span>
                </div>
                @empty
                <p class="text-secondary small mb-0">No hay entregas programadas para hoy.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Demorados --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Pedidos demorados</h2>
                @forelse($demorados as $pedido)
                <div class="d-flex flex-wrap justify-content-between align-items-center border border-danger-subtle rounded px-3 py-2 mb-2">
                    <div>
                        <a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a>
                        <span class="ms-1">{{ $pedido->cliente->nombreCompleto() }}</span>
                    </div>
                    <div class="text-danger small">
                        venció el {{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}
                        <span class="badge {{ $pedido->badgeEstado() }} ms-1">{{ $pedido->etiquetaEstado() }}</span>
                    </div>
                </div>
                @empty
                <p class="text-secondary small mb-0">No hay pedidos demorados. 🎉</p>
                @endforelse
                @if($demorados->count() === 10)
                <a href="{{ route('pedidos.index', ['estado' => 'demorados']) }}" class="small">Ver todos los demorados…</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Entregados hoy --}}
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-bag-check me-2"></i>Entregados hoy</h2>
                @forelse($entregadosHoy as $pedido)
                <span class="badge text-bg-success me-1 mb-1">
                    #{{ $pedido->id }} — {{ $pedido->cliente->nombreCompleto() }}
                </span>
                @empty
                <p class="text-secondary small mb-0">Todavía no se registraron entregas hoy.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
