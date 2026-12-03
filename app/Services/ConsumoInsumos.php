<?php

namespace App\Services;

use App\Exceptions\StockInsuficienteException;
use App\Models\Insumo;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Consumo de insumos por receta (RQ06).
 *
 * Al pasar un pedido a producción se descuenta del stock lo que indican las
 * recetas de sus prendas; si después se modifican las prendas se registra
 * solo la diferencia, y si se cancela se devuelve todo. Cada movimiento queda
 * asociado al pedido, y lo ya consumido se calcula a partir de esos movimientos.
 *
 * Debe usarse dentro de una transacción: si falta stock lanza
 * StockInsuficienteException antes de registrar nada.
 */
class ConsumoInsumos
{
    /**
     * Lleva lo consumido por el pedido a lo que pide su receta actual.
     *
     * @return Collection<int, Insumo> Insumos con egresos (para controlar stock bajo).
     */
    public function descontar(Pedido $pedido, ?User $usuario): Collection
    {
        $necesidades = $this->necesidades($pedido);

        // Aviso en el historial la primera vez que se descuenta, si alguna prenda no tiene receta.
        $sinReceta = $this->consumido($pedido) === [] ? $this->tiposSinReceta($pedido) : [];
        $notas = $sinReceta === [] ? [] : ['Sin receta cargada (no descuentan stock): '.implode(', ', $sinReceta).'.'];

        return $this->ajustar($pedido, $usuario, $necesidades, 'Ajuste por modificación del pedido #'.$pedido->id, $notas);
    }

    /**
     * Devuelve al stock todo lo que había consumido el pedido.
     */
    public function devolver(Pedido $pedido, ?User $usuario): void
    {
        $this->ajustar($pedido, $usuario, [], 'Devolución por cancelación del pedido #'.$pedido->id);
    }

    /**
     * Cantidad de cada insumo que requiere el pedido: los avíos de la receta
     * de cada prenda más los metros de la tela elegida en cada línea (nada
     * si la trae el cliente).
     *
     * @return array<int, float> insumo_id => cantidad
     */
    public function necesidades(Pedido $pedido): array
    {
        $pedido->load('items.tipoPrenda.insumos');
        $totales = [];

        foreach ($pedido->items as $item) {
            foreach ($item->tipoPrenda?->insumos ?? [] as $insumo) {
                $totales[$insumo->id] = ($totales[$insumo->id] ?? 0) + (float) $insumo->pivot->cantidad * $item->cantidad;
            }

            if ($item->tela_id !== null && $item->tipoPrenda?->llevaTela()) {
                $totales[$item->tela_id] = ($totales[$item->tela_id] ?? 0) + (float) $item->tipoPrenda->metros_tela * $item->cantidad;
            }
        }

        return array_map(fn (float $cantidad) => round($cantidad, 2), $totales);
    }

    /**
     * Lo que el pedido tiene consumido hoy: egresos menos ingresos asociados.
     *
     * @return array<int, float> insumo_id => cantidad
     */
    public function consumido(Pedido $pedido): array
    {
        return $pedido->movimientosStock()
            ->selectRaw('insumo_id, sum(case when tipo = ? then cantidad else -cantidad end) as neto', [MovimientoStock::TIPO_EGRESO])
            ->groupBy('insumo_id')
            ->pluck('neto', 'insumo_id')
            ->map(fn ($neto) => round((float) $neto, 2))
            ->all();
    }

    /**
     * Registra los egresos/ingresos necesarios para que lo consumido por el
     * pedido quede igual a $objetivo.
     *
     * @param  array<int, float>  $objetivo
     * @param  array<int, string>  $notas  Texto extra para el historial del pedido.
     * @return Collection<int, Insumo>
     */
    private function ajustar(Pedido $pedido, ?User $usuario, array $objetivo, string $motivoIngreso, array $notas = []): Collection
    {
        $consumido = $this->consumido($pedido);
        $diferencias = [];

        foreach (array_keys($objetivo + $consumido) as $insumoId) {
            $diferencia = round(($objetivo[$insumoId] ?? 0) - ($consumido[$insumoId] ?? 0), 2);
            if (abs($diferencia) >= 0.01) {
                $diferencias[$insumoId] = $diferencia;
            }
        }

        if ($diferencias === []) {
            if ($notas !== []) {
                $pedido->registrarHistorial($usuario, implode(' ', $notas));
            }

            return collect();
        }

        $insumos = Insumo::whereIn('id', array_keys($diferencias))->lockForUpdate()->get()->keyBy('id');

        $faltantes = [];
        foreach ($diferencias as $insumoId => $diferencia) {
            $insumo = $insumos[$insumoId];
            if ($diferencia > (float) $insumo->cantidad_disponible) {
                $faltantes[] = sprintf(
                    '%s (hacen falta %s y hay %s)',
                    $insumo->nombre,
                    $insumo->cantidadConUnidad($diferencia),
                    $insumo->cantidadConUnidad()
                );
            }
        }

        if ($faltantes !== []) {
            throw new StockInsuficienteException($faltantes);
        }

        $descontados = [];
        $devueltos = [];

        foreach ($diferencias as $insumoId => $diferencia) {
            $insumo = $insumos[$insumoId];
            $esEgreso = $diferencia > 0;

            $insumo->movimientos()->create([
                'user_id' => $usuario?->id,
                'pedido_id' => $pedido->id,
                'tipo' => $esEgreso ? MovimientoStock::TIPO_EGRESO : MovimientoStock::TIPO_INGRESO,
                'cantidad' => abs($diferencia),
                'observaciones' => $esEgreso ? 'Consumo pedido #'.$pedido->id : $motivoIngreso,
            ]);

            $insumo->update(['cantidad_disponible' => (float) $insumo->cantidad_disponible - $diferencia]);

            if ($esEgreso) {
                $descontados[] = $insumo->nombre.' '.$insumo->cantidadConUnidad($diferencia);
            } else {
                $devueltos[] = $insumo->nombre.' '.$insumo->cantidadConUnidad(-$diferencia);
            }
        }

        $partes = [];
        if ($descontados !== []) {
            $partes[] = 'Insumos descontados del stock: '.implode(', ', $descontados).'.';
        }
        if ($devueltos !== []) {
            $partes[] = 'Insumos devueltos al stock: '.implode(', ', $devueltos).'.';
        }
        $pedido->registrarHistorial($usuario, implode(' ', [...$partes, ...$notas]));

        return $insumos->filter(fn (Insumo $insumo) => $diferencias[$insumo->id] > 0)->values();
    }

    /**
     * Tipos de prenda del pedido que todavía no tienen receta
     * (usa las relaciones cargadas por necesidades()).
     *
     * @return array<int, string>
     */
    private function tiposSinReceta(Pedido $pedido): array
    {
        return $pedido->items
            ->map(fn ($item) => $item->tipoPrenda)
            ->filter(fn ($tipo) => $tipo !== null && $tipo->insumos->isEmpty() && ! $tipo->llevaTela())
            ->pluck('nombre')
            ->unique()
            ->values()
            ->all();
    }
}
