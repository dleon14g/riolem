<?php

namespace Database\Seeders;

use App\Models\TipoPrenda;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de tipos de prenda.
 */
class TipoPrendaSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            'Remera', 'Pantalón', 'Buzo', 'Campera', 'Camisa',
            'Vestido', 'Pollera', 'Short', 'Delantal', 'Uniforme',
        ];

        foreach ($tipos as $nombre) {
            TipoPrenda::firstOrCreate(['nombre' => $nombre], ['activo' => true]);
        }
    }
}
