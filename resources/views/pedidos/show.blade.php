@extends('layouts.app')

@section('titulo', 'Pedido #'.$pedido->id)

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Pedido #{{ $pedido->id }}</li>
    </ol>
</nav>

<div class="row g-3">
    {{-- Datos principales --}}
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <h1 class="h5 mb-0">
                        Pedido #{{ $pedido->id }}
                        <span class="badge {{ $pedido->badgeEstado() }} ms-1">{{ $pedido->etiquetaEstado() }}</span>
                        @if($pedido->estaDemorado())
                            <span class="badge text-bg-danger ms-1">Demorado</span>
                        @endif
                    </h1>
                    @if($pedido->estaAbierto() && (auth()->user()->esAdministrador() || auth()->user()->esResponsable()))
                    <a href="{{ route('pedidos.edit', $pedido) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-pencil me-1"></i>Modificar
                    </a>
                    @endif
                </div>

                <dl class="row mb-0">
                    <dt class="col-sm-4">Cliente</dt>
                    <dd class="col-sm-8">
                        <a href="{{ route('clientes.show', $pedido->cliente) }}" class="text-decoration-none">
                            {{ $pedido->cliente->nombreCompleto() }}
                        </a>
                    </dd>

                    <dt class="col-sm-4">Fecha estimada de entrega</dt>
                    <dd class="col-sm-8">{{ $pedido->fecha_estimada_entrega?->format('d/m/Y') }}</dd>

                    @if($pedido->fecha_entrega)
                    <dt class="col-sm-4">Fecha de entrega</dt>
                    <dd class="col-sm-8">{{ $pedido->fecha_entrega->format('d/m/Y') }}</dd>
                    @endif

                    <dt class="col-sm-4">Registrado por</dt>
                    <dd class="col-sm-8">{{ $pedido->usuario?->nombreCompleto() ?? '—' }} el {{ $pedido->created_at->format('d/m/Y H:i') }}</dd>

                    <dt class="col-sm-4">Observaciones</dt>
                    <dd class="col-sm-8">{{ $pedido->observaciones ?: '—' }}</dd>
                </dl>

                <h2 class="h6 mt-4 mb-2">Prendas ({{ $pedido->cantidadTotal() }} en total)</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tipo de prenda</th>
                                <th>Tela</th>
                                <th>Talle</th>
                                <th>Color</th>
                                <th class="text-end">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pedido->items as $item)
                            <tr>
                                <td>{{ $item->tipoPrenda->nombre }}</td>
                                <td>{{ $item->etiquetaTela() }}</td>
                                <td>{{ $item->talle ?: '—' }}</td>
                                <td>{{ $item->color ?: '—' }}</td>
                                <td class="text-end">{{ $item->cantidad }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Acciones e historial --}}
    <div class="col-12 col-lg-5">
        @if(count($pedido->estadosSiguientes()) > 0 || $pedido->estaAbierto())
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Acciones</h2>

                @if(count($pedido->estadosSiguientes()) > 0)
                <form method="POST" action="{{ route('pedidos.cambiarEstado', $pedido) }}" class="d-flex gap-2 mb-2">
                    @csrf
                    @method('PATCH')
                    <select name="estado" class="form-select form-select-sm" required aria-label="Nuevo estado">
                        <option value="" disabled selected>Cambiar estado a…</option>
                        @foreach($pedido->estadosSiguientes() as $estadoPosible)
                            @unless($estadoPosible === \App\Models\Pedido::ESTADO_ENTREGADO && auth()->user()->esOperario())
                            <option value="{{ $estadoPosible }}">{{ $estados[$estadoPosible] }}</option>
                            @endunless
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-riolem btn-sm text-nowrap">
                        <i class="bi bi-arrow-right-circle me-1"></i>Aplicar
                    </button>
                </form>
                @endif

                @if($pedido->estaAbierto() && (auth()->user()->esAdministrador() || auth()->user()->esResponsable()))
                <form method="POST" action="{{ route('pedidos.cancelar', $pedido) }}"
                      onsubmit="return confirm('¿Confirmás cancelar el pedido #{{ $pedido->id }}? Esta acción no se puede deshacer.');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-x-circle me-1"></i>Cancelar pedido
                    </button>
                </form>
                @endif
            </div>
        </div>
        @endif

        @if($pedido->estaAbierto())
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Registrar observación de producción</h2>
                <form method="POST" action="{{ route('pedidos.observaciones.store', $pedido) }}">
                    @csrf
                    <textarea name="texto" rows="2" maxlength="1000" required
                              class="form-control form-control-sm mb-2 @error('texto') is-invalid @enderror"
                              placeholder="Ej: falta tela para la segunda tanda">{{ old('texto') }}</textarea>
                    @error('texto')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-chat-left-text me-1"></i>Guardar observación
                    </button>
                </form>
            </div>
        </div>
        @endif

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Historial del pedido</h2>
                @forelse($pedido->historiales as $entrada)
                <div class="d-flex gap-2 mb-3">
                    <div class="text-secondary"><i class="bi bi-clock-history"></i></div>
                    <div class="small">
                        <div>{{ $entrada->descripcion }}</div>
                        <div class="text-secondary">
                            {{ $entrada->usuario?->nombreCompleto() ?? 'Sistema' }} —
                            {{ $entrada->created_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-secondary small mb-0">No hay cambios registrados para este pedido.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
