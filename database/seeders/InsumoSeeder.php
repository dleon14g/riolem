<?php

namespace Database\Seeders;

use App\Models\Insumo;
use Illuminate\Database\Seeder;

/**
 * Insumos de ejemplo para pruebas.
 */
class InsumoSeeder extends Seeder
{
    public function run(): void
    {
        $insumos = [
            ['nombre' => 'Tela algodón blanca', 'categoria' => 'Tela', 'unidad' => 'm', 'cantidad_disponible' => 50, 'stock_minimo' => 10],
            ['nombre' => 'Tela jersey negra', 'categoria' => 'Tela', 'unidad' => 'm', 'cantidad_disponible' => 25, 'stock_minimo' => 8],
            ['nombre' => 'Hilo poliéster blanco', 'categoria' => 'Hilo', 'unidad' => 'u', 'cantidad_disponible' => 12, 'stock_minimo' => 4],
            ['nombre' => 'Botones 15mm', 'categoria' => 'Avíos', 'unidad' => 'u', 'cantidad_disponible' => 300, 'stock_minimo' => 50],
            ['nombre' => 'Cierre 20cm', 'categoria' => 'Avíos', 'unidad' => 'u', 'cantidad_disponible' => 3, 'stock_minimo' => 10],
        ];

        foreach ($insumos as $datos) {
            Insumo::firstOrCreate(['nombre' => $datos['nombre']], $datos);
        }
    }
}
