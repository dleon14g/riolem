<?php

use App\Models\Configuracion;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Tareas programadas de Riolem (RQ07)
|--------------------------------------------------------------------------
| Revisión diaria de stock bajo y pedidos demorados. El horario se configura
| desde la pantalla de Configuración (CU-34); si la base no está disponible
| se usa el valor por defecto. En desarrollo se ejecuta con
| `php artisan schedule:work` (o manualmente con
| `php artisan riolem:detectar-alertas`).
*/
$horaRevision = '08:00';

try {
    $configurada = Configuracion::obtener(Configuracion::ALERTAS_HORA_REVISION);

    if (filled($configurada) && Str::isMatch('/^([01]\d|2[0-3]):[0-5]\d$/', $configurada)) {
        $horaRevision = $configurada;
    }
} catch (Throwable) {
    // La base todavía no está migrada: se mantiene el horario por defecto.
}

Schedule::command('riolem:detectar-alertas')->dailyAt($horaRevision);
