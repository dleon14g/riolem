@extends('layouts.app')

@section('titulo', $insumo->nombre)

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('insumos.index') }}">Stock e insumos</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $insumo->nombre }}</li>
    </ol>
</nav>

<div class="row g-3">
    {{-- Datos y movimiento --}}
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <h1 class="h5 mb-0">{{ $insumo->nombre }}</h1>
                    <a href="{{ route('insumos.edit', $insumo) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-pencil me-1"></i>Modificar
                    </a>
                </div>

                <dl class="row mb-0">
                    <dt class="col-6">Disponible</dt>
                    <dd class="col-6">
                        <span class="fs-5 fw-bold">{{ $insumo->cantidadConUnidad() }}</span>
                        @if($insumo->tieneStockBajo())
                            <span class="badge text-bg-warning ms-1">Stock bajo</span>
                        @endif
                    </dd>

                    <dt class="col-6">Stock mínimo</dt>
                    <dd class="col-6">{{ (float) $insumo->stock_minimo > 0 ? $insumo->cantidadConUnidad((float) $insumo->stock_minimo) : 'Sin alerta configurada' }}</dd>

                    <dt class="col-6">Categoría</dt>
                    <dd class="col-6">{{ $insumo->categoria ?: '—' }}</dd>

                    <dt class="col-6">Observaciones</dt>
                    <dd class="col-6">{{ $insumo->observaciones ?: '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Registrar movimiento</h2>
                <form method="POST" action="{{ route('insumos.movimientos.store', $insumo) }}" novalidate>
                    @csrf
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="tipo" class="form-label small text-secondary mb-1">Tipo</label>
                            <select id="tipo" name="tipo" class="form-select form-select-sm @error('tipo') is-invalid @enderror" required>
                                <option value="ingreso" @selected(old('tipo') === 'ingreso')>Ingreso (+)</option>
                                <option value="egreso" @selected(old('tipo') === 'egreso')>Egreso (−)</option>
                            </select>
                            @error('tipo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6">
                            <label for="cantidad" class="form-label small text-secondary mb-1">Cantidad</label>
                            <input type="number" id="cantidad" name="cantidad" step="0.01" min="0.01"
                                   value="{{ old('cantidad') }}"
                                   class="form-control form-control-sm @error('cantidad') is-invalid @enderror" required>
                            @error('cantidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="observaciones_mov" class="form-label small text-secondary mb-1">Observación</label>
                            <input type="text" id="observaciones_mov" name="observaciones" maxlength="255"
                                   value="{{ old('observaciones') }}" class="form-control form-control-sm"
                                   placeholder="Ej: compra a proveedor, corte pedido #12">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-riolem btn-sm">
                                <i class="bi bi-arrow-down-up me-1"></i>Registrar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Historial de movimientos --}}
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Últimos movimientos</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th class="text-end">Cantidad</th>
                                <th class="d-none d-md-table-cell">Usuario</th>
                                <th class="d-none d-md-table-cell">Observación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movimientos as $movimiento)
                            <tr>
                                <td>{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($movimiento->esIngreso())
                                        <span class="badge text-bg-success">Ingreso</span>
                                    @else
                                        <span class="badge text-bg-danger">Egreso</span>
                                    @endif
                                </td>
                                <td class="text-end">{{ $insumo->cantidadConUnidad((float) $movimiento->cantidad) }}</td>
                                <td class="d-none d-md-table-cell">{{ $movimiento->usuario?->nombreCompleto() ?? '—' }}</td>
                                <td class="d-none d-md-table-cell small text-secondary">
                                    {{ $movimiento->observaciones ?: '—' }}
                                    @if($movimiento->pedido_id)
                                        <a href="{{ route('pedidos.show', $movimiento->pedido_id) }}" class="ms-1">Ver pedido</a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">Todavía no hay movimientos registrados.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
