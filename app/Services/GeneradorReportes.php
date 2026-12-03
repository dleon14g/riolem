<?php

namespace App\Services;

use App\Models\Insumo;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use Illuminate\Support\Collection;

/**
 * Construye los reportes del sistema (CU-32, CU-40).
 *
 * Cada reporte devuelve un título, las columnas y las filas ya formateadas,
 * de modo que la misma estructura sirva para la pantalla, la impresión
 * y la exportación a CSV.
 */
class GeneradorReportes
{
    /**
     * Reportes disponibles con su etiqueta.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'pedidos' => 'Pedidos',
        'produccion' => 'Producción',
        'entregas' => 'Entregas',
        'stock' => 'Stock de insumos',
        'movimientos' => 'Movimientos de stock',
    ];

    /**
     * Genera el reporte solicitado.
     *
     * @param  array{desde?: ?string, hasta?: ?string, estado?: ?string, cliente_id?: ?string}  $filtros
     * @return array{titulo: string, columnas: array<int, string>, filas: Collection<int, array<int, string>>}
     */
    public function generar(string $tipo, array $filtros = []): array
    {
        return match ($tipo) {
            'produccion' => $this->produccion($filtros),
            'entregas' => $this->entregas($filtros),
            'stock' => $this->stock(),
            'movimientos' => $this->movimientos($filtros),
            default => $this->pedidos($filtros),
        };
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function pedidos(array $filtros): array
    {
        $consulta = Pedido::query()->with(['cliente', 'items.tipoPrenda']);

        $this->aplicarRangoFechas($consulta, $filtros, 'fecha_estimada_entrega');

        if (filled($filtros['estado'] ?? null)) {
            $filtros['estado'] === 'demorados'
                ? $consulta->demorados()
                : $consulta->where('estado', $filtros['estado']);
        }

        if (filled($filtros['cliente_id'] ?? null)) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }

        $filas = $consulta->orderBy('fecha_estimada_entrega')->get()->map(fn (Pedido $pedido) => [
            '#'.$pedido->id,
            $pedido->cliente->nombreCompleto(),
            $pedido->items->map(fn ($i) => $i->descripcion())->implode(' | '),
            (string) $pedido->cantidadTotal(),
            $pedido->fecha_estimada_entrega?->format('d/m/Y') ?? '',
            $pedido->fecha_entrega?->format('d/m/Y') ?? '',
            $pedido->etiquetaEstado().($pedido->estaDemorado() ? ' (demorado)' : ''),
        ]);

        return [
            'titulo' => 'Reporte de pedidos',
            'columnas' => ['Pedido', 'Cliente', 'Prendas', 'Cantidad', 'Entrega estimada', 'Entrega real', 'Estado'],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function produccion(array $filtros): array
    {
        $consulta = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->whereIn('estado', array_merge(Pedido::estadosAbiertos(), [Pedido::ESTADO_FINALIZADO]));

        $this->aplicarRangoFechas($consulta, $filtros, 'fecha_estimada_entrega');

        if (filled($filtros['cliente_id'] ?? null)) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }

        $filas = $consulta
            ->orderByRaw("field(estado, 'en_produccion', 'pausado', 'pendiente', 'finalizado')")
            ->orderBy('fecha_estimada_entrega')
            ->get()
            ->map(fn (Pedido $pedido) => [
                '#'.$pedido->id,
                $pedido->cliente->nombreCompleto(),
                (string) $pedido->cantidadTotal(),
                $pedido->etiquetaEstado(),
                $pedido->fecha_estimada_entrega?->format('d/m/Y') ?? '',
                $pedido->estaDemorado() ? 'Sí' : 'No',
                $pedido->created_at->format('d/m/Y'),
            ]);

        return [
            'titulo' => 'Reporte de producción',
            'columnas' => ['Pedido', 'Cliente', 'Prendas', 'Estado', 'Entrega estimada', 'Demorado', 'Registrado'],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function entregas(array $filtros): array
    {
        $consulta = Pedido::query()
            ->with(['cliente', 'items.tipoPrenda'])
            ->where('estado', Pedido::ESTADO_ENTREGADO);

        $this->aplicarRangoFechas($consulta, $filtros, 'fecha_entrega');

        if (filled($filtros['cliente_id'] ?? null)) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }

        $filas = $consulta->orderByDesc('fecha_entrega')->get()->map(function (Pedido $pedido) {
            $diferencia = null;

            if ($pedido->fecha_entrega && $pedido->fecha_estimada_entrega) {
                $diferencia = (int) $pedido->fecha_estimada_entrega->diffInDays($pedido->fecha_entrega, false);
            }

            return [
                '#'.$pedido->id,
                $pedido->cliente->nombreCompleto(),
                (string) $pedido->cantidadTotal(),
                $pedido->fecha_estimada_entrega?->format('d/m/Y') ?? '',
                $pedido->fecha_entrega?->format('d/m/Y') ?? '',
                $diferencia === null ? '' : ($diferencia <= 0 ? 'En término' : $diferencia.' día(s) tarde'),
            ];
        });

        return [
            'titulo' => 'Reporte de entregas',
            'columnas' => ['Pedido', 'Cliente', 'Prendas', 'Entrega estimada', 'Entrega real', 'Cumplimiento'],
            'filas' => $filas,
        ];
    }

    private function stock(): array
    {
        $filas = Insumo::query()->orderBy('nombre')->get()->map(fn (Insumo $insumo) => [
            $insumo->nombre,
            $insumo->categoria ?? '',
            $insumo->cantidadConUnidad(),
            (float) $insumo->stock_minimo > 0 ? $insumo->cantidadConUnidad((float) $insumo->stock_minimo) : '—',
            $insumo->tieneStockBajo() ? 'Stock bajo' : 'Normal',
        ]);

        return [
            'titulo' => 'Reporte de stock de insumos',
            'columnas' => ['Insumo', 'Categoría', 'Disponible', 'Stock mínimo', 'Situación'],
            'filas' => $filas,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function movimientos(array $filtros): array
    {
        $consulta = MovimientoStock::query()->with(['insumo', 'usuario']);

        $this->aplicarRangoFechas($consulta, $filtros, 'created_at');

        $filas = $consulta->latest('id')->get()->map(fn (MovimientoStock $movimiento) => [
            $movimiento->created_at->format('d/m/Y H:i'),
            $movimiento->insumo?->nombre ?? '',
            $movimiento->esIngreso() ? 'Ingreso' : 'Egreso',
            $movimiento->insumo?->cantidadConUnidad((float) $movimiento->cantidad) ?? (string) $movimiento->cantidad,
            $movimiento->usuario?->nombreCompleto() ?? '',
            $movimiento->observaciones ?? '',
        ]);

        return [
            'titulo' => 'Reporte de movimientos de stock',
            'columnas' => ['Fecha', 'Insumo', 'Tipo', 'Cantidad', 'Usuario', 'Observación'],
            'filas' => $filas,
        ];
    }

    /**
     * Aplica el rango de fechas del filtro sobre la columna indicada.
     *
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarRangoFechas($consulta, array $filtros, string $columna): void
    {
        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate($columna, '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate($columna, '<=', $filtros['hasta']);
        }
    }
}
