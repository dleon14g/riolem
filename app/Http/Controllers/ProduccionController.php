<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Módulo de producción (CU-14, CU-15, CU-16, CU-17, CU-43, CU-44, CU-45, CU-49).
 * Los cambios de estado se registran a través de pedidos.cambiarEstado;
 * este controlador arma la vista de trabajo diario del taller.
 */
class ProduccionController extends Controller
{
    /**
     * Tablero de producción: resumen (CU-49) y listado de pedidos
     * pendientes, en producción y pausados (CU-14, CU-44).
     */
    public function index(Request $request): View
    {
        $filtro = $request->string('estado')->toString();

        // Resumen general de producción (CU-49).
        $resumen = [
            'pendientes' => Pedido::where('estado', Pedido::ESTADO_PENDIENTE)->count(),
            'enProduccion' => Pedido::where('estado', Pedido::ESTADO_EN_PRODUCCION)->count(),
            'pausados' => Pedido::where('estado', Pedido::ESTADO_PAUSADO)->count(),
            'finalizados' => Pedido::where('estado', Pedido::ESTADO_FINALIZADO)->count(),
            'demorados' => Pedido::demorados()->count(),
        ];

        $pedidos = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->when(
                $filtro !== '' && in_array($filtro, Pedido::estadosAbiertos(), true),
                fn ($c) => $c->where('estado', $filtro),
                fn ($c) => $c->whereIn('estado', Pedido::estadosAbiertos())
            )
            ->orderByRaw("field(estado, 'en_produccion', 'pausado', 'pendiente')")
            ->orderBy('fecha_estimada_entrega')
            ->paginate(10)
            ->withQueryString();

        return view('produccion.index', [
            'pedidos' => $pedidos,
            'resumen' => $resumen,
            'filtro' => $filtro,
        ]);
    }

    /**
     * Registra una observación sobre la producción de un pedido (CU-43).
     * Queda asentada en el historial del pedido.
     */
    public function registrarObservacion(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:1000'],
        ], [
            'texto.required' => 'Escribí la observación antes de guardarla.',
            'texto.max' => 'La observación no puede superar los 1000 caracteres.',
        ]);

        if (! $pedido->estaAbierto()) {
            return redirect()
                ->route('pedidos.show', $pedido)
                ->withErrors(['pedido' => 'Solo se pueden registrar observaciones en pedidos en curso.']);
        }

        $pedido->registrarHistorial($request->user(), 'Observación de producción: '.$datos['texto']);

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('estado', 'La observación fue registrada correctamente.');
    }
}
