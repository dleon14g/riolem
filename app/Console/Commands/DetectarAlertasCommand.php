<?php

namespace App\Console\Commands;

use App\Services\DetectorAlertas;
use Illuminate\Console\Command;

/**
 * Comando de tareas automáticas (RQ07): revisa stock y pedidos y
 * genera las alertas correspondientes. Programado en routes/console.php.
 */
class DetectarAlertasCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'riolem:detectar-alertas';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detecta stock bajo y pedidos demorados, generando alertas (CU-25, CU-26)';

    /**
     * Execute the console command.
     */
    public function handle(DetectorAlertas $detector): int
    {
        $stockBajo = $detector->detectarStockBajo();
        $demorados = $detector->detectarPedidosDemorados();

        $this->info("Alertas nuevas — stock bajo: {$stockBajo}, pedidos demorados: {$demorados}.");

        return self::SUCCESS;
    }
}
