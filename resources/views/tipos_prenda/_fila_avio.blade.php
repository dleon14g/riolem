{{-- Una línea de avío de la receta. $indice puede ser '__INDICE__' (plantilla para JS). --}}
<div class="row g-2 align-items-start mb-2 fila-avio">
    <div class="col-12 col-md-6">
        <label class="visually-hidden" for="avio_{{ $indice }}">Insumo</label>
        <select id="avio_{{ $indice }}" name="avios[{{ $indice }}][insumo_id]"
                class="form-select form-select-sm @error('avios.'.$indice.'.insumo_id') is-invalid @enderror" required>
            <option value="">Seleccionar insumo…</option>
            @foreach($avios->groupBy(fn ($insumo) => $insumo->categoria ?: 'Sin categoría') as $categoria => $grupo)
                <optgroup label="{{ $categoria }}">
                    @foreach($grupo as $insumo)
                        <option value="{{ $insumo->id }}" data-unidad="{{ $insumo->unidad }}"
                                @selected((string) ($linea['insumo_id'] ?? '') === (string) $insumo->id)>
                            {{ $insumo->nombre }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="col-8 col-md-4">
        <label class="visually-hidden" for="cantidad_{{ $indice }}">Cantidad por unidad</label>
        <div class="input-group input-group-sm">
            <input type="number" id="cantidad_{{ $indice }}" name="avios[{{ $indice }}][cantidad]" value="{{ $linea['cantidad'] ?? '' }}"
                   step="0.01" min="0.01" placeholder="Cantidad" required
                   class="form-control @error('avios.'.$indice.'.cantidad') is-invalid @enderror">
            <span class="input-group-text unidad-avio" style="min-width: 2.5rem;">{{ $unidades[$linea['insumo_id'] ?? ''] ?? '—' }}</span>
        </div>
    </div>
    <div class="col-4 col-md-2 text-end text-md-start">
        <button type="button" class="btn btn-outline-danger btn-sm quitar-avio" title="Quitar insumo">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</div>
