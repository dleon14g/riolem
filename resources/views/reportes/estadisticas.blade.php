@extends('layouts.app')

@section('titulo', 'Estadísticas')

@push('estilos')
<style>
    /* Gráficos propios en HTML/CSS: sin librerías externas y se imprimen bien. */
    .viz {
        --serie-registrados: #1baf7a;
        --serie-entregados: #eb6834;
        --serie-unica: #0e4240;
        --viz-pista: #e8efeb;
        --viz-texto: #52605b;
    }
    .viz-barra-pista { background: var(--viz-pista); border-radius: 4px; height: 14px; overflow: hidden; }
    .viz-barra { height: 100%; border-radius: 0 4px 4px 0; background: var(--serie-unica); min-width: 2px; }
    .viz-columnas { display: flex; align-items: flex-end; gap: 10px; height: 170px; }
    .viz-mes { flex: 1 1 0; display: flex; flex-direction: column; justify-content: flex-end; gap: 4px; }
    .viz-par { display: flex; align-items: flex-end; gap: 2px; height: 140px; }
    .viz-columna { flex: 1 1 0; border-radius: 4px 4px 0 0; min-height: 2px; }
    .viz-columna.registrados { background: var(--serie-registrados); }
    .viz-columna.entregados { background: var(--serie-entregados); }
    .viz-valor { font-size: 11px; color: var(--viz-texto); text-align: center; line-height: 1; }
    .viz-eje { font-size: 11px; color: var(--viz-texto); text-align: center; border-top: 1px solid var(--viz-pista); padding-top: 4px; }
    .viz-leyenda { display: flex; gap: 16px; font-size: 12px; color: var(--viz-texto); }
    .viz-punto { width: 10px; height: 10px; border-radius: 2px; display: inline-block; }
</style>
@endpush

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Estadísticas</h1>
    <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-table me-1"></i>Ver reportes
    </a>
</div>

{{-- Indicadores generales --}}
<div class="row g-2 mb-4 viz">
    @php
        $indicadores = [
            ['valor' => $resumen['totalPedidos'], 'texto' => 'Pedidos registrados'],
            ['valor' => $resumen['entregados'], 'texto' => 'Pedidos entregados'],
            ['valor' => $resumen['cumplimiento'] === null ? '—' : $resumen['cumplimiento'].'%', 'texto' => 'Entregados en término'],
            ['valor' => $resumen['demoraPromedio'] === null ? '—' : $resumen['demoraPromedio'].' d', 'texto' => 'Desvío promedio de entrega'],
            ['valor' => $resumen['insumos'], 'texto' => 'Insumos registrados'],
            ['valor' => $resumen['stockBajo'], 'texto' => 'Con stock bajo', 'alerta' => $resumen['stockBajo'] > 0],
        ];
    @endphp
    @foreach($indicadores as $indicador)
    <div class="col-6 col-md-4 col-xl-2">
        <div @class(['card border-0 shadow-sm h-100', 'bg-danger-subtle' => $indicador['alerta'] ?? false])>
            <div class="card-body py-3 px-3">
                <div class="fs-3 fw-bold lh-1">{{ $indicador['valor'] }}</div>
                <div class="small text-secondary mt-1">{{ $indicador['texto'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3 viz">
    {{-- Pedidos por estado --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-1">Pedidos por estado</h2>
                <p class="small text-secondary mb-3">Distribución de todos los pedidos registrados.</p>

                @php $maximoEstado = max(1, $pedidosPorEstado->max('total')); @endphp

                @foreach($pedidosPorEstado as $fila)
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="small text-secondary text-end" style="width: 108px; flex: none;">{{ $fila['etiqueta'] }}</div>
                    <div class="viz-barra-pista flex-grow-1" title="{{ $fila['etiqueta'] }}: {{ $fila['total'] }} pedido(s)">
                        <div class="viz-barra" style="width: {{ round($fila['total'] / $maximoEstado * 100, 1) }}%;"></div>
                    </div>
                    <div class="small fw-semibold text-end" style="width: 32px; flex: none;">{{ $fila['total'] }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Clientes con más pedidos --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-1">Clientes con más pedidos</h2>
                <p class="small text-secondary mb-3">Los cinco clientes más frecuentes del taller.</p>

                @php $maximoCliente = max(1, $topClientes->max('pedidos_count') ?? 1); @endphp

                @forelse($topClientes as $cliente)
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="small text-secondary text-truncate text-end" style="width: 132px; flex: none;">{{ $cliente->nombreCompleto() }}</div>
                    <div class="viz-barra-pista flex-grow-1" title="{{ $cliente->nombreCompleto() }}: {{ $cliente->pedidos_count }} pedido(s)">
                        <div class="viz-barra" style="width: {{ round($cliente->pedidos_count / $maximoCliente * 100, 1) }}%;"></div>
                    </div>
                    <div class="small fw-semibold text-end" style="width: 32px; flex: none;">{{ $cliente->pedidos_count }}</div>
                </div>
                @empty
                <p class="text-secondary small mb-0">Todavía no hay pedidos registrados.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Evolución mensual --}}
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h2 class="h6 mb-1">Pedidos por mes</h2>
                        <p class="small text-secondary mb-0">Registrados y entregados en los últimos seis meses.</p>
                    </div>
                    <div class="viz-leyenda">
                        <span><span class="viz-punto" style="background: var(--serie-registrados);"></span> Registrados</span>
                        <span><span class="viz-punto" style="background: var(--serie-entregados);"></span> Entregados</span>
                    </div>
                </div>

                @php $maximoMes = max(1, $meses->max(fn ($m) => max($m['registrados'], $m['entregados']))); @endphp

                <div class="viz-columnas">
                    @foreach($meses as $mes)
                    <div class="viz-mes">
                        <div class="viz-valor">{{ $mes['registrados'] }} / {{ $mes['entregados'] }}</div>
                        <div class="viz-par">
                            <div class="viz-columna registrados"
                                 style="height: {{ round($mes['registrados'] / $maximoMes * 100, 1) }}%;"
                                 title="{{ $mes['etiqueta'] }}: {{ $mes['registrados'] }} pedido(s) registrado(s)"></div>
                            <div class="viz-columna entregados"
                                 style="height: {{ round($mes['entregados'] / $maximoMes * 100, 1) }}%;"
                                 title="{{ $mes['etiqueta'] }}: {{ $mes['entregados'] }} pedido(s) entregado(s)"></div>
                        </div>
                        <div class="viz-eje">{{ $mes['etiqueta'] }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
