{{-- Formulario compartido de alta/edición de pedidos (CU-09, CU-11). --}}
@php
    // Líneas a mostrar: las del old() si falló la validación, las del pedido si es edición, o una vacía.
    $lineas = old('items', isset($pedido)
        ? $pedido->items->map(fn ($i) => [
            'tipo_prenda_id' => $i->tipo_prenda_id,
            'tela' => $i->tela_cliente ? 'cliente' : $i->tela_id,
            'talle' => $i->talle,
            'color' => $i->color,
            'cantidad' => $i->cantidad,
        ])->toArray()
        : [['tipo_prenda_id' => '', 'tela' => '', 'talle' => '', 'color' => '', 'cantidad' => 1]]);
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="cliente_id" class="form-label">Cliente <span class="text-danger">*</span></label>
        <select id="cliente_id" name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror" required>
            <option value="" disabled @selected(old('cliente_id', $pedido->cliente_id ?? '') === '')>Seleccionar cliente…</option>
            @foreach($clientes as $cliente)
                <option value="{{ $cliente->id }}" @selected((string) old('cliente_id', $pedido->cliente_id ?? '') === (string) $cliente->id)>
                    {{ $cliente->nombreCompleto() }}
                </option>
            @endforeach
        </select>
        @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">
            ¿Cliente nuevo? <a href="{{ route('clientes.create') }}">Registralo primero acá</a>.
        </div>
    </div>

    <div class="col-12 col-md-6">
        <label for="fecha_estimada_entrega" class="form-label">Fecha estimada de entrega <span class="text-danger">*</span></label>
        <input type="date" id="fecha_estimada_entrega" name="fecha_estimada_entrega"
               value="{{ old('fecha_estimada_entrega', isset($pedido) ? $pedido->fecha_estimada_entrega?->format('Y-m-d') : '') }}"
               class="form-control @error('fecha_estimada_entrega') is-invalid @enderror" required>
        @error('fecha_estimada_entrega')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label mb-1">Prendas del pedido <span class="text-danger">*</span></label>
        @error('items')<div class="text-danger small mb-1">{{ $message }}</div>@enderror
        @if($errors->has('items.*.tela'))<div class="text-danger small mb-1">{{ $errors->first('items.*.tela') }}</div>@endif
        <div class="form-text mt-0 mb-2">La tela elegida es la que se descuenta del stock al pasar el pedido a producción.</div>

        <div class="table-responsive">
            <table class="table align-middle mb-2" id="tablaItems">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 180px;">Tipo de prenda</th>
                        <th style="min-width: 180px;">Tela</th>
                        <th style="min-width: 90px;">Talle</th>
                        <th style="min-width: 120px;">Color</th>
                        <th style="min-width: 90px;">Cantidad</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lineas as $indice => $linea)
                    <tr class="fila-item">
                        <td data-label="Tipo de prenda">
                            <select name="items[{{ $indice }}][tipo_prenda_id]"
                                    class="form-select form-select-sm @error('items.'.$indice.'.tipo_prenda_id') is-invalid @enderror" required>
                                <option value="">Seleccionar…</option>
                                @foreach($tiposPrenda as $tipo)
                                    <option value="{{ $tipo->id }}" @selected((string) ($linea['tipo_prenda_id'] ?? '') === (string) $tipo->id)>
                                        {{ $tipo->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td data-label="Tela">
                            <select name="items[{{ $indice }}][tela]"
                                    class="form-select form-select-sm @error('items.'.$indice.'.tela') is-invalid @enderror">
                                <option value="">Seleccionar…</option>
                                @foreach($telas as $tela)
                                    <option value="{{ $tela->id }}" @selected((string) ($linea['tela'] ?? '') === (string) $tela->id)>
                                        {{ $tela->nombre }}
                                    </option>
                                @endforeach
                                <option value="cliente" @selected(($linea['tela'] ?? '') === 'cliente')>La trae el cliente</option>
                            </select>
                        </td>
                        <td data-label="Talle">
                            <input type="text" name="items[{{ $indice }}][talle]" value="{{ $linea['talle'] ?? '' }}"
                                   class="form-control form-control-sm" maxlength="20" placeholder="M / 42">
                        </td>
                        <td data-label="Color">
                            <input type="text" name="items[{{ $indice }}][color]" value="{{ $linea['color'] ?? '' }}"
                                   class="form-control form-control-sm" maxlength="50" placeholder="Azul">
                        </td>
                        <td data-label="Cantidad">
                            <input type="number" name="items[{{ $indice }}][cantidad]" value="{{ $linea['cantidad'] ?? 1 }}"
                                   class="form-control form-control-sm @error('items.'.$indice.'.cantidad') is-invalid @enderror"
                                   min="1" required>
                        </td>
                        <td class="text-end celda-quitar">
                            <button type="button" class="btn btn-outline-danger btn-sm quitar-fila" title="Quitar línea">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <button type="button" class="btn btn-outline-secondary btn-sm" id="agregarFila">
            <i class="bi bi-plus-lg me-1"></i>Agregar prenda
        </button>
    </div>

    <div class="col-12">
        <label for="observaciones" class="form-label">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="3"
                  class="form-control @error('observaciones') is-invalid @enderror"
                  placeholder="Detalles del pedido, telas, apliques, etc.">{{ old('observaciones', $pedido->observaciones ?? '') }}</textarea>
        @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-riolem">
        <i class="bi bi-check-lg me-1"></i>Guardar pedido
    </button>
    <a href="{{ isset($pedido) ? route('pedidos.show', $pedido) : route('pedidos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

@push('estilos')
<style>
    /* En celulares la tabla de prendas no entra a lo ancho: cada línea pasa a ser
       un bloque con tipo de prenda y tela arriba, y talle/color/cantidad/quitar abajo. */
    @media (max-width: 767.98px) {
        #tablaItems, #tablaItems tbody { display: block; }
        #tablaItems thead { display: none; }
        #tablaItems tr.fila-item {
            display: grid;
            grid-template-columns: 1fr 1fr 4.5rem auto;
            gap: .5rem;
            padding: .75rem 0;
            border-bottom: 1px solid var(--bs-border-color);
        }
        #tablaItems tr.fila-item > td { display: block; padding: 0; border: 0; }
        #tablaItems tr.fila-item > td:nth-child(-n+2) { grid-column: 1 / -1; }
        #tablaItems tr.fila-item > td[data-label]::before {
            content: attr(data-label);
            display: block;
            font-size: .75rem;
            color: var(--bs-secondary-color);
            margin-bottom: .125rem;
        }
        #tablaItems tr.fila-item > td.celda-quitar { align-self: end; }
    }
</style>
@endpush

@push('scripts')
<script>
    // Alta y baja dinámica de líneas del pedido (sin dependencias externas).
    (function () {
        const tabla = document.querySelector('#tablaItems tbody');
        const botonAgregar = document.getElementById('agregarFila');

        function renumerar() {
            tabla.querySelectorAll('tr.fila-item').forEach(function (fila, indice) {
                fila.querySelectorAll('select, input').forEach(function (campo) {
                    campo.name = campo.name.replace(/items\[\d+\]/, 'items[' + indice + ']');
                });
            });
        }

        botonAgregar.addEventListener('click', function () {
            const primera = tabla.querySelector('tr.fila-item');
            const nueva = primera.cloneNode(true);
            nueva.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; s.classList.remove('is-invalid'); });
            nueva.querySelectorAll('input[type="text"]').forEach(function (i) { i.value = ''; i.classList.remove('is-invalid'); });
            nueva.querySelectorAll('input[type="number"]').forEach(function (i) { i.value = 1; i.classList.remove('is-invalid'); });
            tabla.appendChild(nueva);
            renumerar();
        });

        tabla.addEventListener('click', function (evento) {
            const boton = evento.target.closest('.quitar-fila');
            if (!boton) return;
            if (tabla.querySelectorAll('tr.fila-item').length <= 1) {
                alert('El pedido debe tener al menos una prenda.');
                return;
            }
            boton.closest('tr').remove();
            renumerar();
        });
    })();
</script>
@endpush
