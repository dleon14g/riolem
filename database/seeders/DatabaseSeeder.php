<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Usuarios iniciales del sistema Riolem.
     * ⚠ Cambiar las contraseñas antes de entregar al cliente real.
     */
    public function run(): void
    {
        $this->call(TipoPrendaSeeder::class);
        $this->call(InsumoSeeder::class);

        User::create([
            'name' => 'María',
            'apellido' => 'García',
            'email' => 'admin@riolem.test',
            'password' => 'admin1234',
            'rol' => User::ROL_ADMINISTRADOR,
            'activo' => true,
        ]);

        // Usuarios de prueba para verificar roles y permisos.
        User::create([
            'name' => 'Rocío',
            'apellido' => 'García',
            'email' => 'responsable@riolem.test',
            'password' => 'responsable1234',
            'rol' => User::ROL_RESPONSABLE,
            'activo' => true,
        ]);

        User::create([
            'name' => 'Geraldine',
            'apellido' => 'Cifuentes',
            'email' => 'operario@riolem.test',
            'password' => 'operario1234',
            'rol' => User::ROL_OPERARIO,
            'activo' => true,
        ]);
    }
}
