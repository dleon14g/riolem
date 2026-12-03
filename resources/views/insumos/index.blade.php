@extends('layouts.app')

@section('titulo', 'Stock e insumos')

@section('contenido')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Stock e insumos</h1>
    <a href="{{ route('insumos.create') }}" class="btn btn-riolem btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo insumo
    </a>
</div>

@if($cantidadStockBajo > 0 && ! $soloBajo)
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span><i class="bi bi-exclamation-triangle me-1"></i>Hay {{ $cantidadStockBajo }} insumo(s) con stock bajo.</span>
    <a href="{{ route('insumos.index', ['bajo' => 1]) }}" class="btn btn-outline-dark btn-sm">Ver solo stock bajo</a>
</div>
@elseif($soloBajo)
<div class="mb-3">
    <a href="{{ route('insumos.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-x-lg me-1"></i>Quitar filtro de stock bajo
    </a>
</div>
@endif

<form method="GET" action="{{ route('insumos.index') }}" class="mb-3" role="search">
    @if($soloBajo)<input type="hidden" name="bajo" value="1">@endif
    <div class="input-group">
        <input type="search" name="q" value="{{ $busqueda }}" class="form-control"
               placeholder="Buscar por nombre o categoría" aria-label="Buscar insumos">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Insumo</th>
                    <th scope="col" class="d-none d-md-table-cell">Categoría</th>
                    <th scope="col">Disponible</th>
                    <th scope="col" class="d-none d-sm-table-cell">Mínimo</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($insumos as $insumo)
                <tr @class(['table-warning' => $insumo->tieneStockBajo()])>
                    <td>
                        <a href="{{ route('insumos.show', $insumo) }}" class="text-decoration-none fw-semibold">{{ $insumo->nombre }}</a>
                        <div class="d-md-none text-secondary small">{{ $insumo->categoria }}</div>
                    </td>
                    <td class="d-none d-md-table-cell">{{ $insumo->categoria ?: '—' }}</td>
                    <td>
                        {{ $insumo->cantidadConUnidad() }}
                        @if($insumo->tieneStockBajo())
                            <span class="badge text-bg-warning ms-1">Stock bajo</span>
                        @endif
                    </td>
                    <td class="d-none d-sm-table-cell">{{ (float) $insumo->stock_minimo > 0 ? $insumo->cantidadConUnidad((float) $insumo->stock_minimo) : '—' }}</td>
                    <td class="text-end">
                        <a href="{{ route('insumos.show', $insumo) }}" class="btn btn-outline-secondary btn-sm" title="Ver y registrar movimientos">
                            <i class="bi bi-arrow-down-up"></i>
                        </a>
                        <a href="{{ route('insumos.edit', $insumo) }}" class="btn btn-outline-secondary btn-sm" title="Modificar">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">
                        @if($busqueda !== '' || $soloBajo)
                            No se encontraron insumos con los filtros aplicados.
                        @else
                            Todavía no hay insumos registrados.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $insumos->links('pagination::bootstrap-5') }}
</div>
@endsection
