<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoPrendaRequest;
use App\Models\TipoPrenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Catálogo de tipos de prenda (mejora sobre RQ03).
 */
class TipoPrendaController extends Controller
{
    /**
     * Listado del catálogo con alta rápida.
     */
    public function index(): View
    {
        $tiposPrenda = TipoPrenda::withCount(['items', 'insumos'])->orderBy('nombre')->get();

        return view('tipos_prenda.index', compact('tiposPrenda'));
    }

    /**
     * Registra un tipo de prenda.
     */
    public function store(TipoPrendaRequest $request): RedirectResponse
    {
        TipoPrenda::create($request->validated() + ['activo' => true]);

        return redirect()
            ->route('tiposPrenda.index')
            ->with('estado', 'El tipo de prenda fue registrado correctamente.');
    }

    /**
     * Renombra un tipo de prenda.
     */
    public function update(TipoPrendaRequest $request, TipoPrenda $tipoPrenda): RedirectResponse
    {
        $tipoPrenda->update($request->validated());

        return redirect()
            ->route('tiposPrenda.index')
            ->with('estado', 'El tipo de prenda fue modificado correctamente.');
    }

    /**
     * Habilita o deshabilita un tipo de prenda para nuevos pedidos.
     */
    public function alternarActivo(TipoPrenda $tipoPrenda): RedirectResponse
    {
        $tipoPrenda->update(['activo' => ! $tipoPrenda->activo]);

        $mensaje = $tipoPrenda->activo
            ? 'El tipo de prenda fue habilitado.'
            : 'El tipo de prenda fue deshabilitado (no aparecerá en pedidos nuevos).';

        return redirect()->route('tiposPrenda.index')->with('estado', $mensaje);
    }
}
