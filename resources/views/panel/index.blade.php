@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
@php
    $esGestion = auth()->user()->esAdministrador() || auth()->user()->esResponsable();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
    <h1 class="h4 mb-0">Hola, {{ auth()->user()->name }}</h1>
    <span class="text-secondary small">{{ today()->locale('es')->translatedFormat('l d \d\e F') }}</span>
</div>
<p class="text-secondary mb-4">Resumen general del taller.</p>

{{-- Indicadores principales (CU-31) --}}
<div class="row g-2 mb-4">
    @php
        $tarjetas = [
            ['valor' => $indicadores['pendientes'], 'texto' => 'Pendientes', 'icono' => 'bi-hourglass', 'url' => route('pedidos.index', ['estado' => 'pendiente'])],
            ['valor' => $indicadores['enProduccion'], 'texto' => 'En producción', 'icono' => 'bi-gear-wide-connected', 'url' => route('produccion.index', ['estado' => 'en_produccion'])],
            ['valor' => $indicadores['demorados'], 'texto' => 'Demorados', 'icono' => 'bi-exclamation-triangle', 'url' => route('pedidos.index', ['estado' => 'demorados']), 'alerta' => $indicadores['demorados'] > 0],
        ];

        if ($esGestion) {
            $tarjetas[] = ['valor' => $indicadores['porEntregar'], 'texto' => 'Por entregar', 'icono' => 'bi-bag-check', 'url' => route('entregas.index')];
            $tarjetas[] = ['valor' => $indicadores['entregadosMes'], 'texto' => 'Entregados este mes', 'icono' => 'bi-check2-circle', 'url' => route('entregas.index', ['solapa' => 'entregados'])];
            $tarjetas[] = ['valor' => $indicadores['stockBajo'], 'texto' => 'Insumos con stock bajo', 'icono' => 'bi-boxes', 'url' => route('insumos.index', ['bajo' => 1]), 'alerta' => $indicadores['stockBajo'] > 0];
        }
    @endphp

    @foreach($tarjetas as $tarjeta)
    <div class="col-6 col-md-4 col-xl-2">
        <a href="{{ $tarjeta['url'] }}" class="text-decoration-none">
            <div @class(['card border-0 shadow-sm h-100', 'bg-danger-subtle' => $tarjeta['alerta'] ?? false])>
                <div class="card-body py-3 px-3">
                    <div class="fs-3 fw-bold text-body lh-1">{{ $tarjeta['valor'] }}</div>
                    <div class="small text-secondary mt-1"><i class="bi {{ $tarjeta['icono'] }} me-1"></i>{{ $tarjeta['texto'] }}</div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

<div class="row g-3">
    {{-- Entregas de hoy --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0"><i class="bi bi-calendar-check me-2"></i>Con entrega hoy</h2>
                    @if($esGestion)
                    <a href="{{ route('agenda.index') }}" class="small text-decoration-none">Ver agenda</a>
                    @endif
                </div>
                @forelse($entregasHoy as $pedido)
                <div class="d-flex justify-content-between align-items-center border rounded px-3 py-2 mb-2">
                    <div>
                        <a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a>
                        <span class="ms-1">{{ $pedido->cliente->nombreCompleto() }}</span>
                    </div>
                    <span class="badge {{ $pedido->badgeEstado() }}">{{ $pedido->etiquetaEstado() }}</span>
                </div>
                @empty
                <p class="text-secondary small mb-0">No hay entregas programadas para hoy.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Alertas recientes --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0"><i class="bi bi-bell me-2"></i>Alertas activas</h2>
                    @if($esGestion)
                    <a href="{{ route('alertas.index') }}" class="small text-decoration-none">Ver todas</a>
                    @endif
                </div>
                @forelse($ultimasAlertas as $alerta)
                <div class="d-flex gap-2 border-bottom py-2">
                    <div class="@if($alerta->tipo === \App\Models\Alerta::TIPO_STOCK_BAJO) text-warning @else text-danger @endif">
                        <i class="bi @if($alerta->tipo === \App\Models\Alerta::TIPO_STOCK_BAJO) bi-box-seam @else bi-clock-history @endif"></i>
                    </div>
                    <div class="small">{{ $alerta->detalle }}</div>
                </div>
                @empty
                <p class="text-secondary small mb-0">No hay alertas activas. El taller está al día.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Accesos rápidos --}}
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Accesos rápidos</h2>
                <div class="d-flex flex-wrap gap-2">
                    @if($esGestion)
                    <a href="{{ route('pedidos.create') }}" class="btn btn-riolem btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Nuevo pedido
                    </a>
                    <a href="{{ route('clientes.create') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-person-plus me-1"></i>Nuevo cliente
                    </a>
                    @endif
                    <a href="{{ route('produccion.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-gear-wide-connected me-1"></i>Producción
                    </a>
                    @if($esGestion)
                    <a href="{{ route('insumos.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-boxes me-1"></i>Stock
                    </a>
                    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-earmark-bar-graph me-1"></i>Reportes
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
