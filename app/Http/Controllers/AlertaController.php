<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Services\DetectorAlertas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visualización y cierre de alertas automáticas (CU-27, CU-50, RQ07).
 */
class AlertaController extends Controller
{
    /**
     * Listado de alertas (CU-27). Antes de mostrar, refresca la detección
     * para que la vista siempre esté al día aunque el scheduler no corra.
     */
    public function index(Request $request, DetectorAlertas $detector): View
    {
        $detector->detectarTodo();

        $solapa = $request->string('solapa')->toString() === 'resueltas' ? 'resueltas' : 'activas';

        $alertas = Alerta::query()
            ->with(['insumo', 'pedido.cliente', 'resueltaPor'])
            ->where('estado', $solapa === 'activas' ? Alerta::ESTADO_ACTIVA : Alerta::ESTADO_RESUELTA)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $cantidadActivas = Alerta::activas()->count();

        return view('alertas.index', compact('alertas', 'solapa', 'cantidadActivas'));
    }

    /**
     * Cierra una alerta activa (CU-50). Solo administrador.
     */
    public function cerrar(Request $request, Alerta $alerta): RedirectResponse
    {
        if (! $alerta->estaActiva()) {
            return redirect()
                ->route('alertas.index')
                ->withErrors(['pedido' => 'La alerta ya se encuentra resuelta.']);
        }

        $alerta->cerrar($request->user());

        return redirect()
            ->route('alertas.index')
            ->with('estado', 'La alerta fue marcada como resuelta.');
    }
}
