<?php

namespace App\Http\Controllers;

use App\Http\Requests\InsumoRequest;
use App\Http\Requests\MovimientoStockRequest;
use App\Models\Insumo;
use App\Models\MovimientoStock;
use App\Services\DetectorAlertas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Administración de insumos y stock (CU-20 a CU-24, CU-41, RQ06).
 */
class InsumoController extends Controller
{
    /**
     * Listado y consulta de stock (CU-22).
     */
    public function index(Request $request): View
    {
        $busqueda = $request->string('q')->trim()->toString();
        $soloBajo = $request->boolean('bajo');

        $insumos = Insumo::query()
            ->buscar($busqueda)
            ->when($soloBajo, fn ($c) => $c->conStockBajo())
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $cantidadStockBajo = Insumo::conStockBajo()->count();

        return view('insumos.index', compact('insumos', 'busqueda', 'soloBajo', 'cantidadStockBajo'));
    }

    /**
     * Formulario de alta de insumo (CU-20).
     */
    public function create(): View
    {
        return view('insumos.create');
    }

    /**
     * Registra un nuevo insumo (CU-20).
     */
    public function store(InsumoRequest $request, DetectorAlertas $detector): RedirectResponse
    {
        $insumo = Insumo::create($request->validated());

        // Si ya nace por debajo del mínimo, se genera la alerta (CU-25).
        $detector->generarPorStockBajo($insumo);

        return redirect()
            ->route('insumos.index')
            ->with('estado', 'El insumo fue registrado correctamente.');
    }

    /**
     * Detalle del insumo con últimos movimientos (CU-22).
     */
    public function show(Insumo $insumo): View
    {
        $movimientos = $insumo->movimientos()->with('usuario')->limit(20)->get();

        return view('insumos.show', compact('insumo', 'movimientos'));
    }

    /**
     * Formulario de edición (CU-21, CU-41).
     */
    public function edit(Insumo $insumo): View
    {
        return view('insumos.edit', compact('insumo'));
    }

    /**
     * Actualiza un insumo, incluido su stock mínimo (CU-21, CU-41).
     */
    public function update(InsumoRequest $request, Insumo $insumo, DetectorAlertas $detector): RedirectResponse
    {
        $insumo->update($request->validated());

        $detector->generarPorStockBajo($insumo->refresh());

        return redirect()
            ->route('insumos.index')
            ->with('estado', 'El insumo fue modificado correctamente.');
    }

    /**
     * Registra un ingreso o egreso de stock (CU-23, CU-24).
     */
    public function registrarMovimiento(MovimientoStockRequest $request, Insumo $insumo, DetectorAlertas $detector): RedirectResponse
    {
        $datos = $request->validated();
        $cantidad = (float) $datos['cantidad'];
        $esEgreso = $datos['tipo'] === MovimientoStock::TIPO_EGRESO;

        if ($esEgreso && $cantidad > (float) $insumo->cantidad_disponible) {
            return back()->withErrors([
                'cantidad' => 'No hay stock suficiente: quedan '.$insumo->cantidadConUnidad().'.',
            ])->withInput();
        }

        DB::transaction(function () use ($insumo, $datos, $cantidad, $esEgreso, $request) {
            $insumo->movimientos()->create([
                'user_id' => $request->user()->id,
                'tipo' => $datos['tipo'],
                'cantidad' => $cantidad,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $insumo->update([
                'cantidad_disponible' => (float) $insumo->cantidad_disponible + ($esEgreso ? -$cantidad : $cantidad),
            ]);
        });

        // Control automático tras cada movimiento (CU-25).
        $detector->generarPorStockBajo($insumo->refresh());

        $mensaje = $esEgreso
            ? 'El egreso fue registrado correctamente.'
            : 'El ingreso fue registrado correctamente.';

        return redirect()->route('insumos.show', $insumo)->with('estado', $mensaje);
    }
}
