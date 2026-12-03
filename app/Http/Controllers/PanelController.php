<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Insumo;
use App\Models\Pedido;
use Illuminate\View\View;

/**
 * Panel principal de seguimiento (CU-31, RQ09).
 * Centraliza los indicadores de la operación diaria del taller.
 */
class PanelController extends Controller
{
    public function index(): View
    {
        $indicadores = [
            'pendientes' => Pedido::where('estado', Pedido::ESTADO_PENDIENTE)->count(),
            'enProduccion' => Pedido::where('estado', Pedido::ESTADO_EN_PRODUCCION)->count(),
            'pausados' => Pedido::where('estado', Pedido::ESTADO_PAUSADO)->count(),
            'demorados' => Pedido::demorados()->count(),
            'porEntregar' => Pedido::where('estado', Pedido::ESTADO_FINALIZADO)->count(),
            'entregadosMes' => Pedido::where('estado', Pedido::ESTADO_ENTREGADO)
                ->whereDate('fecha_entrega', '>=', today()->startOfMonth())
                ->count(),
            'stockBajo' => Insumo::conStockBajo()->count(),
            'alertasActivas' => Alerta::activas()->count(),
        ];

        // Entregas programadas para hoy (acceso rápido a la agenda, CU-39).
        $entregasHoy = Pedido::query()
            ->with('cliente')
            ->whereIn('estado', array_merge(Pedido::estadosAbiertos(), [Pedido::ESTADO_FINALIZADO]))
            ->whereDate('fecha_estimada_entrega', today())
            ->orderByRaw("field(estado, 'finalizado', 'en_produccion', 'pausado', 'pendiente')")
            ->limit(5)
            ->get();

        $ultimasAlertas = Alerta::query()
            ->with(['insumo', 'pedido.cliente'])
            ->activas()
            ->latest('id')
            ->limit(5)
            ->get();

        return view('panel.index', compact('indicadores', 'entregasHoy', 'ultimasAlertas'));
    }
}
