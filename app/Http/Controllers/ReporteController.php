<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Insumo;
use App\Models\Pedido;
use App\Services\GeneradorReportes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes, exportación y estadísticas (CU-32, CU-40, CU-48, RQ11).
 */
class ReporteController extends Controller
{
    /**
     * Pantalla de reportes con filtros y resultado en pantalla (CU-32).
     */
    public function index(Request $request, GeneradorReportes $generador): View
    {
        $tipo = $this->tipoValido($request);
        $filtros = $this->filtros($request);

        $reporte = $generador->generar($tipo, $filtros);

        return view('reportes.index', [
            'tipo' => $tipo,
            'tipos' => GeneradorReportes::TIPOS,
            'filtros' => $filtros,
            'reporte' => $reporte,
            'clientes' => Cliente::orderBy('apellido')->orderBy('nombre')->get(),
            'estados' => Pedido::ESTADOS,
        ]);
    }

    /**
     * Vista optimizada para imprimir o guardar como PDF (CU-40).
     */
    public function imprimir(Request $request, GeneradorReportes $generador): View
    {
        $tipo = $this->tipoValido($request);
        $filtros = $this->filtros($request);

        return view('reportes.imprimir', [
            'reporte' => $generador->generar($tipo, $filtros),
            'filtros' => $filtros,
            'generadoPor' => $request->user()->nombreCompleto(),
        ]);
    }

    /**
     * Exporta el reporte a CSV, listo para abrir en Excel (CU-40).
     */
    public function exportar(Request $request, GeneradorReportes $generador): StreamedResponse
    {
        $tipo = $this->tipoValido($request);
        $reporte = $generador->generar($tipo, $this->filtros($request));

        $nombre = 'riolem-'.$tipo.'-'.now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($reporte) {
            $salida = fopen('php://output', 'w');

            // BOM UTF-8 para que Excel muestre bien los acentos.
            fwrite($salida, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($salida, $reporte['columnas'], ';');

            foreach ($reporte['filas'] as $fila) {
                fputcsv($salida, $fila, ';');
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Estadísticas generales del taller (CU-48).
     */
    public function estadisticas(): View
    {
        // Pedidos por estado.
        $porEstado = Pedido::query()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $pedidosPorEstado = collect(Pedido::ESTADOS)
            ->map(fn ($etiqueta, $clave) => [
                'etiqueta' => $etiqueta,
                'total' => (int) ($porEstado[$clave] ?? 0),
                'clave' => $clave,
            ])
            ->values();

        // Pedidos registrados y entregados en los últimos 6 meses.
        $meses = collect(range(5, 0))->map(function (int $atras) {
            $mes = today()->startOfMonth()->subMonths($atras);

            return [
                'etiqueta' => $mes->locale('es')->translatedFormat('M y'),
                'registrados' => Pedido::whereBetween('created_at', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])->count(),
                'entregados' => Pedido::where('estado', Pedido::ESTADO_ENTREGADO)
                    ->whereBetween('fecha_entrega', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])
                    ->count(),
            ];
        });

        // Clientes con más pedidos.
        $topClientes = Cliente::query()
            ->withCount('pedidos')
            ->having('pedidos_count', '>', 0)
            ->orderByDesc('pedidos_count')
            ->limit(5)
            ->get();

        $entregados = Pedido::where('estado', Pedido::ESTADO_ENTREGADO)
            ->whereNotNull('fecha_entrega')
            ->get();

        $enTermino = $entregados->filter(
            fn (Pedido $p) => $p->fecha_estimada_entrega === null
                || $p->fecha_entrega->lessThanOrEqualTo($p->fecha_estimada_entrega)
        )->count();

        $resumen = [
            'totalPedidos' => Pedido::count(),
            'entregados' => $entregados->count(),
            'cumplimiento' => $entregados->count() > 0 ? round($enTermino / $entregados->count() * 100) : null,
            'demoraPromedio' => $this->demoraPromedio($entregados),
            'insumos' => Insumo::count(),
            'stockBajo' => Insumo::conStockBajo()->count(),
        ];

        return view('reportes.estadisticas', compact('pedidosPorEstado', 'meses', 'topClientes', 'resumen'));
    }

    /**
     * Promedio de días entre la fecha estimada y la real de entrega.
     */
    private function demoraPromedio($entregados): ?float
    {
        $conFechas = $entregados->filter(fn (Pedido $p) => $p->fecha_estimada_entrega && $p->fecha_entrega);

        if ($conFechas->isEmpty()) {
            return null;
        }

        return round($conFechas->avg(
            fn (Pedido $p) => $p->fecha_estimada_entrega->diffInDays($p->fecha_entrega, false)
        ), 1);
    }

    private function tipoValido(Request $request): string
    {
        $tipo = $request->string('tipo')->toString();

        return array_key_exists($tipo, GeneradorReportes::TIPOS) ? $tipo : 'pedidos';
    }

    /**
     * @return array{desde: ?string, hasta: ?string, estado: ?string, cliente_id: ?string}
     */
    private function filtros(Request $request): array
    {
        return [
            'desde' => $this->fechaValida($request->string('desde')->toString()),
            'hasta' => $this->fechaValida($request->string('hasta')->toString()),
            'estado' => $request->string('estado')->toString(),
            'cliente_id' => $request->string('cliente_id')->toString(),
        ];
    }

    private function fechaValida(string $valor): ?string
    {
        if (blank($valor)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $valor)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
