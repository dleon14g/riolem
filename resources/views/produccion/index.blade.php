@extends('layouts.app')

@section('titulo', 'Producción')

@section('contenido')
<h1 class="h4 mb-3">Producción</h1>

{{-- Resumen de producción (CU-49) --}}
<div class="row g-2 mb-3">
    @php
        $tarjetas = [
            ['clave' => 'pendiente', 'valor' => $resumen['pendientes'], 'texto' => 'Pendientes', 'icono' => 'bi-hourglass'],
            ['clave' => 'en_produccion', 'valor' => $resumen['enProduccion'], 'texto' => 'En producción', 'icono' => 'bi-gear-wide-connected'],
            ['clave' => 'pausado', 'valor' => $resumen['pausados'], 'texto' => 'Pausados', 'icono' => 'bi-pause-circle'],
            ['clave' => null, 'valor' => $resumen['finalizados'], 'texto' => 'Finalizados sin entregar', 'icono' => 'bi-check-circle'],
            ['clave' => null, 'valor' => $resumen['demorados'], 'texto' => 'Demorados', 'icono' => 'bi-exclamation-triangle', 'alerta' => true],
        ];
    @endphp
    @foreach($tarjetas as $tarjeta)
    <div class="col-6 col-md">
        @if($tarjeta['clave'])
        <a href="{{ route('produccion.index', ['estado' => $tarjeta['clave']]) }}" class="text-decoration-none">
        @endif
            <div @class(['card border-0 shadow-sm h-100', 'bg-danger-subtle' => $tarjeta['alerta'] ?? false, 'border-bottom border-3 border-success' => $filtro !== '' && $filtro === $tarjeta['clave']])>
                <div class="card-body py-2 px-3">
                    <div class="fs-4 fw-bold text-body">{{ $tarjeta['valor'] }}</div>
                    <div class="small text-secondary text-nowrap"><i class="bi {{ $tarjeta['icono'] }} me-1"></i>{{ $tarjeta['texto'] }}</div>
                </div>
            </div>
        @if($tarjeta['clave'])
        </a>
        @endif
    </div>
    @endforeach
</div>

@if($filtro !== '')
<div class="mb-3">
    <a href="{{ route('produccion.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-x-lg me-1"></i>Quitar filtro: {{ \App\Models\Pedido::ESTADOS[$filtro] ?? $filtro }}
    </a>
</div>
@endif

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
                    <th scope="col" class="text-end">Acciones de producción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pedidos as $pedido)
                <tr @class(['table-danger' => $pedido->estaDemorado()])>
                    <td><a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none fw-semibold">#{{ $pedido->id }}</a></td>
                    <td>{{ $pedido->cliente->nombreCompleto() }}</td>
                    <td class="d-none d-md-table-cell small">
                        {{ $pedido->items->take(2)->map(fn ($i) => $i->descripcion())->implode(' · ') }}
                        @if($pedido->items->count() > 2)<span class="text-secondary">y {{ $pedido->items->count() - 2 }} más…</span>@endif
                    </td>
                    <td>{{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}</td>
                    <td><span class="badge {{ $pedido->badgeEstado() }}">{{ $pedido->etiquetaEstado() }}</span></td>
                    <td class="text-end">
                        @if($pedido->estado === \App\Models\Pedido::ESTADO_PENDIENTE)
                            <form method="POST" action="{{ route('pedidos.cambiarEstado', $pedido) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="en_produccion">
                                <button type="submit" class="btn btn-riolem btn-sm" title="Iniciar producción">
                                    <i class="bi bi-play-fill"></i><span class="d-none d-lg-inline ms-1">Iniciar</span>
                                </button>
                            </form>
                        @elseif($pedido->estado === \App\Models\Pedido::ESTADO_EN_PRODUCCION)
                            <form method="POST" action="{{ route('pedidos.cambiarEstado', $pedido) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="pausado">
                                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Pausar producción">
                                    <i class="bi bi-pause-fill"></i><span class="d-none d-lg-inline ms-1">Pausar</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('pedidos.cambiarEstado', $pedido) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="finalizado">
                                <button type="submit" class="btn btn-riolem btn-sm" title="Finalizar producción"
                                        onclick="return confirm('¿Confirmás finalizar la producción del pedido #{{ $pedido->id }}?');">
                                    <i class="bi bi-check-lg"></i><span class="d-none d-lg-inline ms-1">Finalizar</span>
                                </button>
                            </form>
                        @elseif($pedido->estado === \App\Models\Pedido::ESTADO_PAUSADO)
                            <form method="POST" action="{{ route('pedidos.cambiarEstado', $pedido) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="en_produccion">
                                <button type="submit" class="btn btn-riolem btn-sm" title="Reanudar producción">
                                    <i class="bi bi-play-fill"></i><span class="d-none d-lg-inline ms-1">Reanudar</span>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-secondary py-4">
                        No hay pedidos en producción actualmente.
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
