@extends('layouts.app')

@section('titulo', 'Tipos de prenda')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Tipos de prenda</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Tipos de prenda</h1>
</div>

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-3">
        <form method="POST" action="{{ route('tiposPrenda.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-6">
                <label for="nombre" class="form-label small text-secondary mb-1">Nuevo tipo de prenda</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}"
                       class="form-control form-control-sm @error('nombre') is-invalid @enderror"
                       placeholder="Ej: Chomba" maxlength="100" required>
                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-riolem btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Agregar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Receta</th>
                    <th scope="col" class="d-none d-md-table-cell">Usado en líneas</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tiposPrenda as $tipo)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('tiposPrenda.update', $tipo) }}" class="d-flex gap-2" style="max-width: 320px;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="nombre" value="{{ $tipo->nombre }}" maxlength="100" required
                                   class="form-control form-control-sm" aria-label="Nombre del tipo de prenda">
                            <button type="submit" class="btn btn-outline-secondary btn-sm" title="Guardar nombre">
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                    </td>
                    <td class="small">
                        @if($tipo->llevaTela() || $tipo->insumos_count > 0)
                            <span class="text-nowrap">{{ $tipo->llevaTela() ? rtrim(rtrim(number_format((float) $tipo->metros_tela, 2, ',', ''), '0'), ',').' m de tela' : 'Sin tela' }}</span>
                            <span class="text-secondary text-nowrap">· {{ $tipo->insumos_count }} {{ $tipo->insumos_count === 1 ? 'avío' : 'avíos' }}</span>
                        @else
                            <span class="badge text-bg-warning">Sin receta</span>
                        @endif
                    </td>
                    <td class="d-none d-md-table-cell">{{ $tipo->items_count }}</td>
                    <td>
                        @if($tipo->activo)
                            <span class="badge text-bg-success">Habilitado</span>
                        @else
                            <span class="badge text-bg-secondary">Deshabilitado</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('recetas.edit', $tipo) }}" class="btn btn-outline-secondary btn-sm" title="Editar receta">
                            <i class="bi bi-list-check"></i>
                        </a>
                        <form method="POST" action="{{ route('tiposPrenda.alternarActivo', $tipo) }}" class="d-inline">
                            @csrf
                            @method('PATCH')
                            @if($tipo->activo)
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Deshabilitar para nuevos pedidos">
                                    <i class="bi bi-slash-circle"></i>
                                </button>
                            @else
                                <button type="submit" class="btn btn-outline-success btn-sm" title="Habilitar">
                                    <i class="bi bi-check-circle"></i>
                                </button>
                            @endif
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">Todavía no hay tipos de prenda cargados.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="text-secondary small mt-3 mb-0">
    Los tipos deshabilitados no aparecen al registrar pedidos nuevos, pero se conservan en los pedidos existentes.
    La <i class="bi bi-list-check"></i> receta indica qué se descuenta del stock al pasar un pedido a producción.
</p>
@endsection
