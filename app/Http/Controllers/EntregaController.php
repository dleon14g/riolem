<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registro y seguimiento de entregas (CU-18, CU-19, RQ05).
 */
class EntregaController extends Controller
{
    /**
     * Listado de entregas: pedidos finalizados pendientes de entrega
     * y pedidos ya entregados (CU-19).
     */
    public function index(Request $request): View
    {
        $solapa = $request->string('solapa')->toString() === 'entregados' ? 'entregados' : 'pendientes';
        $busqueda = $request->string('q')->trim()->toString();

        $pendientes = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->where('estado', Pedido::ESTADO_FINALIZADO)
            ->buscar($busqueda)
            ->orderBy('fecha_estimada_entrega')
            ->get();

        $entregados = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->where('estado', Pedido::ESTADO_ENTREGADO)
            ->buscar($busqueda)
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('entregas.index', compact('solapa', 'busqueda', 'pendientes', 'entregados'));
    }

    /**
     * Registra la entrega de un pedido finalizado (CU-18).
     */
    public function registrar(Request $request, Pedido $pedido): RedirectResponse
    {
        if ($pedido->estado !== Pedido::ESTADO_FINALIZADO) {
            return redirect()
                ->route('entregas.index')
                ->withErrors(['pedido' => 'Solo se puede registrar la entrega de pedidos finalizados.']);
        }

        $pedido->update([
            'estado' => Pedido::ESTADO_ENTREGADO,
            'fecha_entrega' => today(),
        ]);

        $pedido->registrarHistorial(
            $request->user(),
            'Pedido entregado al cliente.',
            Pedido::ESTADO_FINALIZADO,
            Pedido::ESTADO_ENTREGADO
        );

        return redirect()
            ->route('entregas.index')
            ->with('estado', "La entrega del pedido #{$pedido->id} fue registrada correctamente.");
    }
}
