{{-- Formulario compartido de alta/edición de clientes (CU-06, CU-07). --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $cliente->nombre ?? '') }}"
               class="form-control @error('nombre') is-invalid @enderror" required>
        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
        <input type="text" id="apellido" name="apellido" value="{{ old('apellido', $cliente->apellido ?? '') }}"
               class="form-control @error('apellido') is-invalid @enderror" required>
        @error('apellido')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="telefono" class="form-label">Teléfono</label>
        <input type="tel" id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono ?? '') }}"
               class="form-control @error('telefono') is-invalid @enderror">
        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="direccion" class="form-label">Dirección</label>
        <input type="text" id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion ?? '') }}"
               class="form-control @error('direccion') is-invalid @enderror">
        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="observaciones" class="form-label">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="3"
                  class="form-control @error('observaciones') is-invalid @enderror"
                  placeholder="Notas sobre el cliente o sus pedidos">{{ old('observaciones', $cliente->observaciones ?? '') }}</textarea>
        @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-riolem">
        <i class="bi bi-check-lg me-1"></i>Guardar
    </button>
    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
