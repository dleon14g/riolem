<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecetaRequest;
use App\Models\Insumo;
use App\Models\TipoPrenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Receta de cada tipo de prenda: lo que se descuenta del stock por unidad
 * al pasar un pedido a producción (ver ConsumoInsumos).
 */
class RecetaController extends Controller
{
    /**
     * Formulario de la receta.
     */
    public function edit(TipoPrenda $tipoPrenda): View
    {
        $tipoPrenda->load('insumos');

        return view('tipos_prenda.receta', [
            'tipoPrenda' => $tipoPrenda,
            // La tela no va en la receta: se elige en cada línea del pedido.
            'avios' => Insumo::where(fn ($c) => $c->where('categoria', '!=', Insumo::CATEGORIA_TELA)->orWhereNull('categoria'))
                ->orderBy('categoria')
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    /**
     * Guarda los metros de tela y reemplaza los avíos de la receta.
     */
    public function update(RecetaRequest $request, TipoPrenda $tipoPrenda): RedirectResponse
    {
        $datos = $request->validated();
        $metros = (float) ($datos['metros_tela'] ?? 0);

        $tipoPrenda->update(['metros_tela' => $metros > 0 ? $metros : null]);

        $tipoPrenda->insumos()->sync(
            collect($datos['avios'] ?? [])
                ->mapWithKeys(fn (array $avio) => [(int) $avio['insumo_id'] => ['cantidad' => $avio['cantidad']]])
                ->all()
        );

        return redirect()
            ->route('tiposPrenda.index')
            ->with('estado', "La receta de {$tipoPrenda->nombre} fue guardada correctamente.");
    }
}
