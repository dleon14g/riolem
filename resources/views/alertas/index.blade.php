@extends('layouts.app')

@section('titulo', 'Alertas')

@section('contenido')
<h1 class="h4 mb-3">Alertas</h1>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a @class(['nav-link', 'active' => $solapa === 'activas']) href="{{ route('alertas.index') }}">
            Activas
            @if($cantidadActivas > 0)<span class="badge text-bg-danger ms-1">{{ $cantidadActivas }}</span>@endif
        </a>
    </li>
    <li class="nav-item">
        <a @class(['nav-link', 'active' => $solapa === 'resueltas']) href="{{ route('alertas.index', ['solapa' => 'resueltas']) }}">
            Resueltas
        </a>
    </li>
</ul>

<div class="card shadow-sm border-0">
    <div class="list-group list-group-flush">
        @forelse($alertas as $alerta)
        <div class="list-group-item py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div class="d-flex gap-3">
                    <div class="fs-4 @if($alerta->tipo === \App\Models\Alerta::TIPO_STOCK_BAJO) text-warning @else text-danger @endif">
                        @if($alerta->tipo === \App\Models\Alerta::TIPO_STOCK_BAJO)
                            <i class="bi bi-box-seam"></i>
                        @else
                            <i class="bi bi-clock-history"></i>
                        @endif
                    </div>
                    <div>
                        <div class="fw-semibold">{{ $alerta->etiquetaTipo() }}</div>
                        <div class="small">{{ $alerta->detalle }}</div>
                        <div class="text-secondary small mt-1">
                            Detectada el {{ $alerta->created_at->format('d/m/Y H:i') }}
                            @if(! $alerta->estaActiva())
                                · resuelta por {{ $alerta->resueltaPor?->nombreCompleto() ?? '—' }}
                                el {{ $alerta->resuelta_en?->format('d/m/Y H:i') }}
                            @endif
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    @if($alerta->insumo)
                        <a href="{{ route('insumos.show', $alerta->insumo) }}" class="btn btn-outline-secondary btn-sm">Ver insumo</a>
                    @endif
                    @if($alerta->pedido)
                        <a href="{{ route('pedidos.show', $alerta->pedido) }}" class="btn btn-outline-secondary btn-sm">Ver pedido</a>
                    @endif
                    @if($alerta->estaActiva() && auth()->user()->esAdministrador())
                    <form method="POST" action="{{ route('alertas.cerrar', $alerta) }}"
                          onsubmit="return confirm('¿Confirmás marcar esta alerta como resuelta?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-riolem btn-sm">
                            <i class="bi bi-check-lg me-1"></i>Resolver
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="list-group-item text-center text-secondary py-4">
            @if($solapa === 'activas')
                No hay alertas activas. El taller está al día. 🎉
            @else
                Todavía no hay alertas resueltas.
            @endif
        </div>
        @endforelse
    </div>
</div>

<div class="mt-3">
    {{ $alertas->links('pagination::bootstrap-5') }}
</div>

<p class="text-secondary small mt-3 mb-0">
    Las alertas se generan automáticamente al detectar stock bajo o pedidos demorados (revisión diaria a las 8:00 y al registrar movimientos de stock).
</p>
@endsection
