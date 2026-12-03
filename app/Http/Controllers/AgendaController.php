<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\View\View;

/**
 * Agenda del día (CU-39): entregas programadas para hoy,
 * pedidos demorados y entregas realizadas en el día.
 */
class AgendaController extends Controller
{
    public function index(): View
    {
        $programadosHoy = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->whereIn('estado', array_merge(Pedido::estadosAbiertos(), [Pedido::ESTADO_FINALIZADO]))
            ->whereDate('fecha_estimada_entrega', today())
            ->orderByRaw("field(estado, 'finalizado', 'en_produccion', 'pausado', 'pendiente')")
            ->get();

        $demorados = Pedido::query()
            ->with(['cliente'])
            ->demorados()
            ->orderBy('fecha_estimada_entrega')
            ->limit(10)
            ->get();

        $entregadosHoy = Pedido::query()
            ->with(['cliente'])
            ->where('estado', Pedido::ESTADO_ENTREGADO)
            ->whereDate('fecha_entrega', today())
            ->orderByDesc('id')
            ->get();

        return view('agenda.index', compact('programadosHoy', 'demorados', 'entregadosHoy'));
    }
}
