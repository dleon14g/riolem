{{-- Formulario compartido de alta/edición de insumos (CU-20, CU-21, CU-41). --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $insumo->nombre ?? '') }}"
               class="form-control @error('nombre') is-invalid @enderror" required>
        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="categoria" class="form-label">Categoría</label>
        <input type="text" id="categoria" name="categoria" value="{{ old('categoria', $insumo->categoria ?? '') }}"
               class="form-control @error('categoria') is-invalid @enderror" maxlength="100" placeholder="Tela, hilo, avíos…">
        @error('categoria')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="unidad" class="form-label">Unidad</label>
        <input type="text" id="unidad" name="unidad" value="{{ old('unidad', $insumo->unidad ?? '') }}"
               class="form-control @error('unidad') is-invalid @enderror" maxlength="20" placeholder="m, u, kg">
        @error('unidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-6 col-md-3">
        <label for="cantidad_disponible" class="form-label">Cantidad disponible <span class="text-danger">*</span></label>
        <input type="number" id="cantidad_disponible" name="cantidad_disponible" step="0.01" min="0"
               value="{{ old('cantidad_disponible', isset($insumo) ? (float) $insumo->cantidad_disponible : 0) }}"
               class="form-control @error('cantidad_disponible') is-invalid @enderror" required
               @isset($insumo) readonly title="La cantidad se modifica registrando ingresos y egresos" @endisset>
        @error('cantidad_disponible')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @isset($insumo)
        <div class="form-text">Se actualiza registrando ingresos y egresos en el detalle del insumo.</div>
        @endisset
    </div>

    <div class="col-6 col-md-3">
        <label for="stock_minimo" class="form-label">Stock mínimo <span class="text-danger">*</span></label>
        <input type="number" id="stock_minimo" name="stock_minimo" step="0.01" min="0"
               value="{{ old('stock_minimo', isset($insumo) ? (float) $insumo->stock_minimo : 0) }}"
               class="form-control @error('stock_minimo') is-invalid @enderror" required>
        @error('stock_minimo')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Con 0 no se generan alertas para este insumo.</div>
    </div>

    <div class="col-12">
        <label for="observaciones" class="form-label">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="2"
                  class="form-control @error('observaciones') is-invalid @enderror"
                  placeholder="Proveedor, color, detalles del material…">{{ old('observaciones', $insumo->observaciones ?? '') }}</textarea>
        @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-riolem">
        <i class="bi bi-check-lg me-1"></i>Guardar
    </button>
    <a href="{{ route('insumos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
