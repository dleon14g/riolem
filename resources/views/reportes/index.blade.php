@extends('layouts.app')

@section('titulo', 'Reportes')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Reportes</h1>
    <a href="{{ route('reportes.estadisticas') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-graph-up me-1"></i>Ver estadísticas
    </a>
</div>

{{-- Selector de reporte y filtros (CU-32) --}}
<form method="GET" action="{{ route('reportes.index') }}" class="card shadow-sm border-0 mb-3">
    <div class="card-body py-3">
        <div class="row g-2">
            <div class="col-12 col-md-3">
                <label for="tipo" class="form-label small text-secondary mb-1">Tipo de reporte</label>
                <select id="tipo" name="tipo" class="form-select form-select-sm">
                    @foreach($tipos as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($tipo === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="desde" class="form-label small text-secondary mb-1">Desde</label>
                <input type="date" id="desde" name="desde" value="{{ $filtros['desde'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-2">
                <label for="hasta" class="form-label small text-secondary mb-1">Hasta</label>
                <input type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-2">
                <label for="estado" class="form-label small text-secondary mb-1">Estado</label>
                <select id="estado" name="estado" class="form-select form-select-sm" @disabled($tipo !== 'pedidos')>
                    <option value="">Todos</option>
                    <option value="demorados" @selected($filtros['estado'] === 'demorados')>Demorados</option>
                    @foreach($estados as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($filtros['estado'] === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="cliente_id" class="form-label small text-secondary mb-1">Cliente</label>
                <select id="cliente_id" name="cliente_id" class="form-select form-select-sm" @disabled($tipo === 'stock' || $tipo === 'movimientos')>
                    <option value="">Todos</option>
                    @foreach($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected((string) $filtros['cliente_id'] === (string) $cliente->id)>
                            {{ $cliente->nombreCompleto() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-1 d-flex align-items-end">
                <button class="btn btn-riolem btn-sm w-100" type="submit"><i class="bi bi-search"></i></button>
            </div>
        </div>
        <div class="form-text mt-2">
            El rango de fechas se aplica sobre la fecha estimada de entrega (pedidos y producción),
            la fecha de entrega (entregas) o la fecha del movimiento.
        </div>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="card-body pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 mb-3">
            {{ $reporte['titulo'] }}
            <span class="text-secondary fw-normal">— {{ $reporte['filas']->count() }} registro(s)</span>
        </h2>
        <div class="mb-3 d-flex gap-2">
            {{-- Exportación (CU-40) --}}
            <a href="{{ route('reportes.exportar', request()->query()) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-filetype-csv me-1"></i>Exportar CSV
            </a>
            <a href="{{ route('reportes.imprimir', request()->query()) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i>Imprimir / PDF
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    @foreach($reporte['columnas'] as $columna)
                        <th scope="col">{{ $columna }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($reporte['filas'] as $fila)
                <tr>
                    @foreach($fila as $celda)
                        <td class="small">{{ $celda }}</td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($reporte['columnas']) }}" class="text-center text-secondary py-4">
                        No se encontraron datos con los filtros seleccionados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
