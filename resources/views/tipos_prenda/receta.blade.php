@extends('layouts.app')

@section('titulo', 'Receta de '.$tipoPrenda->nombre)

@php
    // Líneas a mostrar: las del old() si falló la validación o las guardadas.
    $lineas = old('avios', $tipoPrenda->insumos->map(fn ($insumo) => [
        'insumo_id' => $insumo->id,
        'cantidad' => rtrim(rtrim($insumo->pivot->cantidad, '0'), '.'),
    ])->all());
    $metros = old('metros_tela', $tipoPrenda->metros_tela !== null ? rtrim(rtrim($tipoPrenda->metros_tela, '0'), '.') : '');
    $unidades = $avios->pluck('unidad', 'id');
@endphp

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item"><a href="{{ route('tiposPrenda.index') }}">Tipos de prenda</a></li>
        <li class="breadcrumb-item active" aria-current="page">Receta</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-1">Receta: {{ $tipoPrenda->nombre }}</h1>
        <p class="text-secondary small mb-4">
            Lo que lleva <strong>una unidad</strong> de esta prenda. Al pasar un pedido a producción se descuenta
            del stock multiplicado por la cantidad de cada línea.
        </p>

        @if($errors->any())
            <div class="alert alert-danger py-2 small">
                @foreach(collect($errors->all())->unique() as $mensaje)
                    <div>{{ $mensaje }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('recetas.update', $tipoPrenda) }}" novalidate>
            @csrf
            @method('PUT')

            <h2 class="h6">Tela</h2>
            <div class="row g-2 mb-1">
                <div class="col-8 col-sm-5 col-md-3">
                    <label for="metros_tela" class="visually-hidden">Metros de tela por unidad</label>
                    <div class="input-group input-group-sm">
                        <input type="number" id="metros_tela" name="metros_tela" value="{{ $metros }}" step="0.01" min="0"
                               class="form-control @error('metros_tela') is-invalid @enderror" placeholder="0,7">
                        <span class="input-group-text">m por unidad</span>
                    </div>
                </div>
            </div>
            <div class="form-text mb-4">
                La tela concreta se elige en cada línea del pedido. Dejalo vacío si la prenda no lleva tela:
                en ese caso el pedido no la pide.
            </div>

            <h2 class="h6">Avíos e insumos</h2>
            <p class="form-text mt-0 mb-2">Hilo, botones, cierres, elástico, entretela… con la cantidad por unidad.</p>

            <div id="listaAvios">
                @foreach($lineas as $indice => $linea)
                    @include('tipos_prenda._fila_avio', ['indice' => $indice, 'linea' => $linea])
                @endforeach
            </div>
            <p id="sinAvios" class="text-secondary small fst-italic @if(count($lineas) > 0) d-none @endif">
                Esta prenda todavía no tiene avíos cargados.
            </p>

            <button type="button" class="btn btn-outline-secondary btn-sm" id="agregarAvio">
                <i class="bi bi-plus-lg me-1"></i>Agregar insumo
            </button>

            <div class="alert alert-light border small mt-4 mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Los cambios se aplican a los pedidos que pasen a producción desde ahora. Los que ya están en
                producción se ajustan a la receta nueva solo si se modifican o se reanudan después de una pausa.
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-riolem">
                    <i class="bi bi-check-lg me-1"></i>Guardar receta
                </button>
                <a href="{{ route('tiposPrenda.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<template id="plantillaAvio">
    @include('tipos_prenda._fila_avio', ['indice' => '__INDICE__', 'linea' => ['insumo_id' => '', 'cantidad' => '']])
</template>
@endsection

@push('scripts')
<script>
    // Alta y baja dinámica de avíos; la unidad se actualiza al elegir el insumo.
    (function () {
        const lista = document.getElementById('listaAvios');
        const plantilla = document.getElementById('plantillaAvio');
        const avisoVacio = document.getElementById('sinAvios');
        let siguiente = lista.querySelectorAll('.fila-avio').length;

        function actualizarVacio() {
            avisoVacio.classList.toggle('d-none', lista.querySelector('.fila-avio') !== null);
        }

        function actualizarUnidad(select) {
            const opcion = select.options[select.selectedIndex];
            select.closest('.fila-avio').querySelector('.unidad-avio').textContent = (opcion && opcion.dataset.unidad) || '—';
        }

        document.getElementById('agregarAvio').addEventListener('click', function () {
            const html = plantilla.innerHTML.replace(/__INDICE__/g, siguiente++);
            lista.insertAdjacentHTML('beforeend', html);
            lista.lastElementChild.querySelector('select').focus();
            actualizarVacio();
        });

        lista.addEventListener('click', function (evento) {
            const boton = evento.target.closest('.quitar-avio');
            if (!boton) return;
            boton.closest('.fila-avio').remove();
            actualizarVacio();
        });

        lista.addEventListener('change', function (evento) {
            if (evento.target.matches('select')) actualizarUnidad(evento.target);
        });
    })();
</script>
@endpush
