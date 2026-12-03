<?php

namespace Database\Seeders;

use App\Models\Insumo;
use App\Models\TipoPrenda;
use Illuminate\Database\Seeder;

/**
 * Recetas de ejemplo: metros de tela por unidad de cada tipo de prenda (la
 * tela concreta se elige en cada línea del pedido) y avíos que lleva.
 *
 * Usa los insumos de InsumoSeeder y los de DatosDemoSeeder; los que no
 * existan se saltean, así se puede correr antes o después de los datos demo.
 * Las "Etiquetas bordadas" quedan afuera a propósito: el demo las deja en 0.
 */
class RecetaSeeder extends Seeder
{
    /**
     * Tipo de prenda => metros de tela por unidad.
     *
     * @var array<string, float>
     */
    private const METROS_TELA = [
        'Remera' => 0.7,
        'Pantalón' => 1.2,
        'Buzo' => 1.5,
        'Campera' => 1.8,
        'Camisa' => 1.6,
        'Vestido' => 2.2,
        'Pollera' => 0.9,
        'Short' => 0.6,
        'Delantal' => 1,
        'Uniforme' => 2.5, // chaqueta + pantalón de trabajo
    ];

    /**
     * Tipo de prenda => [avío => cantidad por unidad].
     *
     * @var array<string, array<string, float>>
     */
    private const AVIOS = [
        'Remera' => [
            'Hilo poliéster negro' => 0.05,
        ],
        'Pantalón' => [
            'Botones 15mm' => 1,
            'Hilo poliéster negro' => 0.1,
        ],
        'Buzo' => [
            'Elástico 2cm' => 0.3,
            'Hilo poliéster negro' => 0.1,
        ],
        'Campera' => [
            'Friselina' => 0.5,
            'Cierre 50cm' => 1,
            'Hilo poliéster negro' => 0.15,
        ],
        'Camisa' => [
            'Friselina' => 0.3,
            'Botones 15mm' => 8,
            'Hilo poliéster blanco' => 0.1,
        ],
        'Vestido' => [
            'Cierre 50cm' => 1,
            'Hilo poliéster blanco' => 0.1,
        ],
        'Pollera' => [
            'Cierre 20cm' => 1,
            'Botones 15mm' => 1,
            'Hilo poliéster negro' => 0.05,
        ],
        'Short' => [
            'Elástico 2cm' => 0.8,
            'Hilo poliéster negro' => 0.05,
        ],
        'Delantal' => [
            'Hilo poliéster negro' => 0.05,
        ],
        'Uniforme' => [
            'Botones 20mm' => 6,
            'Vivo reflectivo' => 1.2,
            'Hilo poliéster negro' => 0.15,
        ],
    ];

    public function run(): void
    {
        $insumos = Insumo::whereIn('nombre', collect(self::AVIOS)->flatMap(fn ($avios) => array_keys($avios))->unique())
            ->pluck('id', 'nombre');

        foreach (self::METROS_TELA as $nombreTipo => $metros) {
            $tipo = TipoPrenda::where('nombre', $nombreTipo)->first();
            if ($tipo === null) {
                continue;
            }

            $tipo->update(['metros_tela' => $metros]);

            $lineas = [];
            foreach (self::AVIOS[$nombreTipo] ?? [] as $nombreInsumo => $cantidad) {
                if (isset($insumos[$nombreInsumo])) {
                    $lineas[$insumos[$nombreInsumo]] = ['cantidad' => $cantidad];
                }
            }

            $tipo->insumos()->syncWithoutDetaching($lineas);
        }
    }
}
