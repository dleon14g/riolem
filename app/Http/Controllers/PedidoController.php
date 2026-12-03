<?php

namespace App\Http\Controllers;

use App\Exceptions\StockInsuficienteException;
use App\Http\Requests\PedidoRequest;
use App\Models\Cliente;
use App\Models\Insumo;
use App\Models\Pedido;
use App\Models\TipoPrenda;
use App\Services\ConsumoInsumos;
use App\Services\DetectorAlertas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Gestión de pedidos del taller (CU-09 a CU-13, CU-29, CU-30, CU-42).
 */
class PedidoController extends Controller
{
    /**
     * Listado, búsqueda y filtros de pedidos (CU-10, CU-30, CU-42).
     */
    public function index(Request $request): View
    {
        $busqueda = $request->string('q')->trim()->toString();
        $estado = $request->string('estado')->toString();
        $desde = $request->string('desde')->toString();
        $hasta = $request->string('hasta')->toString();

        $pedidos = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->buscar($busqueda)
            ->when($estado === 'demorados', fn ($c) => $c->demorados())
            ->when($estado !== '' && $estado !== 'demorados', fn ($c) => $c->where('estado', $estado))
            ->when($desde !== '', fn ($c) => $c->whereDate('fecha_estimada_entrega', '>=', $desde))
            ->when($hasta !== '', fn ($c) => $c->whereDate('fecha_estimada_entrega', '<=', $hasta))
            ->orderByRaw("field(estado, 'pendiente', 'en_produccion', 'pausado', 'finalizado', 'entregado', 'cancelado')")
            ->orderBy('fecha_estimada_entrega')
            ->paginate(10)
            ->withQueryString();

        return view('pedidos.index', [
            'pedidos' => $pedidos,
            'busqueda' => $busqueda,
            'estado' => $estado,
            'desde' => $desde,
            'hasta' => $hasta,
            'estados' => Pedido::ESTADOS,
        ]);
    }

    /**
     * Formulario de registro de pedido (CU-09).
     */
    public function create(): View
    {
        return view('pedidos.create', $this->datosFormulario());
    }

    /**
     * Registra un nuevo pedido con sus líneas (CU-09).
     */
    public function store(PedidoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $pedido = DB::transaction(function () use ($datos, $request) {
            $pedido = Pedido::create([
                'cliente_id' => $datos['cliente_id'],
                'user_id' => $request->user()->id,
                'fecha_estimada_entrega' => $datos['fecha_estimada_entrega'],
                'estado' => Pedido::ESTADO_PENDIENTE,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $pedido->items()->createMany($request->lineas());

            $pedido->registrarHistorial(
                $request->user(),
                'Pedido registrado.',
                null,
                Pedido::ESTADO_PENDIENTE
            );

            return $pedido;
        });

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('estado', "El pedido #{$pedido->id} fue registrado correctamente.");
    }

    /**
     * Detalle del pedido con líneas e historial (CU-10, CU-29).
     */
    public function show(Pedido $pedido): View
    {
        $pedido->load(['cliente', 'usuario', 'items.tipoPrenda', 'items.tela', 'historiales.usuario']);

        return view('pedidos.show', [
            'pedido' => $pedido,
            'estados' => Pedido::ESTADOS,
        ]);
    }

    /**
     * Formulario de modificación de pedido (CU-11).
     */
    public function edit(Pedido $pedido): View|RedirectResponse
    {
        if (! $pedido->estaAbierto()) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'No se puede modificar un pedido '.$pedido->etiquetaEstado().'.']);
        }

        $pedido->load('items');

        return view('pedidos.edit', $this->datosFormulario() + ['pedido' => $pedido]);
    }

    /**
     * Actualiza un pedido y reemplaza sus líneas (CU-11).
     */
    public function update(PedidoRequest $request, Pedido $pedido, ConsumoInsumos $consumo, DetectorAlertas $detector): RedirectResponse
    {
        if (! $pedido->estaAbierto()) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'No se puede modificar un pedido '.$pedido->etiquetaEstado().'.']);
        }

        $datos = $request->validated();

        try {
            $insumosConEgreso = DB::transaction(function () use ($pedido, $datos, $request, $consumo) {
                $pedido->update([
                    'cliente_id' => $datos['cliente_id'],
                    'fecha_estimada_entrega' => $datos['fecha_estimada_entrega'],
                    'observaciones' => $datos['observaciones'] ?? null,
                ]);

                // Se reemplazan las líneas por las enviadas en el formulario.
                $pedido->items()->delete();
                $pedido->items()->createMany($request->lineas());

                $pedido->registrarHistorial($request->user(), 'Se modificaron los datos del pedido.');

                // Si ya estaba en producción, el stock se ajusta a las prendas nuevas.
                return $pedido->consumeStock() ? $consumo->descontar($pedido, $request->user()) : collect();
            });
        } catch (StockInsuficienteException $excepcion) {
            return back()->withErrors(['pedido' => $excepcion->getMessage()])->withInput();
        }

        $this->controlarStockBajo($insumosConEgreso, $detector);

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('estado', 'El pedido fue modificado correctamente.');
    }

    /**
     * Cancela un pedido (CU-12).
     */
    public function cancelar(Request $request, Pedido $pedido, ConsumoInsumos $consumo): RedirectResponse
    {
        if (! $pedido->estaAbierto()) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'No se puede cancelar un pedido '.$pedido->etiquetaEstado().'.']);
        }

        DB::transaction(function () use ($pedido, $request, $consumo) {
            $estadoAnterior = $pedido->estado;
            $pedido->update(['estado' => Pedido::ESTADO_CANCELADO]);
            $pedido->registrarHistorial($request->user(), 'Pedido cancelado.', $estadoAnterior, Pedido::ESTADO_CANCELADO);

            // Lo que se había descontado al pasar a producción vuelve al stock.
            $consumo->devolver($pedido, $request->user());
        });

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('estado', 'El pedido fue cancelado.');
    }

    /**
     * Cambia el estado del pedido validando la transición (CU-13).
     */
    public function cambiarEstado(Request $request, Pedido $pedido, ConsumoInsumos $consumo, DetectorAlertas $detector): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'string'],
        ], [
            'estado.required' => 'Seleccioná el nuevo estado.',
        ]);

        $nuevoEstado = $datos['estado'];

        if (! in_array($nuevoEstado, $pedido->estadosSiguientes(), true)) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'No es posible pasar de '.$pedido->etiquetaEstado().' a '.(Pedido::ESTADOS[$nuevoEstado] ?? $nuevoEstado).'.']);
        }

        // Registrar la entrega corresponde a administrador o responsable (CU-18).
        if ($nuevoEstado === Pedido::ESTADO_ENTREGADO && $request->user()->esOperario()) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'Solo el administrador o el responsable pueden registrar la entrega.']);
        }

        $estadoAnterior = $pedido->estado;

        try {
            $insumosConEgreso = DB::transaction(function () use ($pedido, $request, $consumo, $estadoAnterior, $nuevoEstado) {
                $pedido->update([
                    'estado' => $nuevoEstado,
                    'fecha_entrega' => $nuevoEstado === Pedido::ESTADO_ENTREGADO ? today() : $pedido->fecha_entrega,
                ]);

                $pedido->registrarHistorial(
                    $request->user(),
                    'Cambio de estado: '.Pedido::ESTADOS[$estadoAnterior].' → '.Pedido::ESTADOS[$nuevoEstado].'.',
                    $estadoAnterior,
                    $nuevoEstado
                );

                // Al entrar a producción se descuentan los insumos de la receta.
                // Al volver de una pausa no hay diferencia y no se mueve nada.
                return $nuevoEstado === Pedido::ESTADO_EN_PRODUCCION
                    ? $consumo->descontar($pedido, $request->user())
                    : collect();
            });
        } catch (StockInsuficienteException $excepcion) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => $excepcion->getMessage()]);
        }

        $this->controlarStockBajo($insumosConEgreso, $detector);

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('estado', 'El estado del pedido fue actualizado a '.Pedido::ESTADOS[$nuevoEstado].'.');
    }

    /**
     * Genera alertas de stock bajo para los insumos que tuvieron egresos (CU-25).
     *
     * @param  Collection<int, Insumo>  $insumos
     */
    private function controlarStockBajo(Collection $insumos, DetectorAlertas $detector): void
    {
        $insumos->each(fn (Insumo $insumo) => $detector->generarPorStockBajo($insumo->refresh()));
    }

    /**
     * Datos comunes de los formularios de alta/edición.
     *
     * @return array<string, mixed>
     */
    private function datosFormulario(): array
    {
        return [
            'clientes' => Cliente::orderBy('apellido')->orderBy('nombre')->get(),
            'tiposPrenda' => TipoPrenda::activos()->orderBy('nombre')->get(),
            'telas' => Insumo::telas()->orderBy('nombre')->get(),
        ];
    }
}
