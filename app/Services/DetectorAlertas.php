<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\Pedido;

/**
 * Tareas automáticas de control (RQ07): detección de stock bajo (CU-25)
 * y de pedidos demorados (CU-26). Genera una alerta activa por insumo/pedido
 * afectado, sin duplicar mientras la anterior siga activa.
 *
 * Cada alerta nueva dispara la notificación por mensajería (CU-28) si está
 * habilitada en la configuración.
 */
class DetectorAlertas
{
    public function __construct(private readonly TelegramService $telegram) {}

    /**
     * Ejecuta todas las detecciones. Devuelve la cantidad de alertas nuevas.
     */
    public function detectarTodo(): int
    {
        return $this->detectarStockBajo() + $this->detectarPedidosDemorados();
    }

    /**
     * Detecta insumos en o por debajo del stock mínimo (CU-25).
     */
    public function detectarStockBajo(): int
    {
        if (! Configuracion::activa(Configuracion::ALERTAS_STOCK_ACTIVA)) {
            return 0;
        }

        $nuevas = 0;

        Insumo::conStockBajo()
            ->whereDoesntHave('alertas', function ($consulta) {
                $consulta->where('tipo', Alerta::TIPO_STOCK_BAJO)
                    ->where('estado', Alerta::ESTADO_ACTIVA);
            })
            ->get()
            ->each(function (Insumo $insumo) use (&$nuevas) {
                if ($this->generarPorStockBajo($insumo) !== null) {
                    $nuevas++;
                }
            });

        return $nuevas;
    }

    /**
     * Genera la alerta de stock bajo para un insumo puntual si corresponde
     * (se invoca también al registrar egresos de stock).
     */
    public function generarPorStockBajo(Insumo $insumo): ?Alerta
    {
        if (! Configuracion::activa(Configuracion::ALERTAS_STOCK_ACTIVA) || ! $insumo->tieneStockBajo()) {
            return null;
        }

        $yaExiste = $insumo->alertas()
            ->where('tipo', Alerta::TIPO_STOCK_BAJO)
            ->where('estado', Alerta::ESTADO_ACTIVA)
            ->exists();

        if ($yaExiste) {
            return null;
        }

        $alerta = Alerta::create([
            'tipo' => Alerta::TIPO_STOCK_BAJO,
            'insumo_id' => $insumo->id,
            'detalle' => sprintf(
                'Stock bajo de "%s": quedan %s (mínimo configurado: %s).',
                $insumo->nombre,
                $insumo->cantidadConUnidad(),
                $insumo->cantidadConUnidad((float) $insumo->stock_minimo)
            ),
        ]);

        $this->telegram->notificarAlerta($alerta);

        return $alerta;
    }

    /**
     * Detecta pedidos que superaron la fecha estimada sin finalizarse (CU-26).
     */
    public function detectarPedidosDemorados(): int
    {
        if (! Configuracion::activa(Configuracion::ALERTAS_PEDIDOS_ACTIVA)) {
            return 0;
        }

        $nuevas = 0;

        Pedido::demorados()
            ->with('cliente')
            ->whereDoesntHave('alertas', function ($consulta) {
                $consulta->where('tipo', Alerta::TIPO_PEDIDO_DEMORADO)
                    ->where('estado', Alerta::ESTADO_ACTIVA);
            })
            ->get()
            ->each(function (Pedido $pedido) use (&$nuevas) {
                $alerta = Alerta::create([
                    'tipo' => Alerta::TIPO_PEDIDO_DEMORADO,
                    'pedido_id' => $pedido->id,
                    'detalle' => sprintf(
                        'El pedido #%d de %s está demorado: la fecha estimada era el %s.',
                        $pedido->id,
                        $pedido->cliente->nombreCompleto(),
                        $pedido->fecha_estimada_entrega?->format('d/m/Y')
                    ),
                ]);

                $this->telegram->notificarAlerta($alerta);
                $nuevas++;
            });

        return $nuevas;
    }
}
