<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarContrasenaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\InsumoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\TipoPrendaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web de Riolem
|--------------------------------------------------------------------------
| Sprint 1: autenticación (CU-01, CU-02), usuarios (CU-03/04/05)
| y clientes (CU-06/07/08).
| Sprint 2: pedidos (CU-09..13, CU-29, CU-30, CU-42) y catálogo
| de tipos de prenda.
| Sprint 3: producción (CU-14..17, CU-43..45, CU-49), entregas
| (CU-18, CU-19) y agenda (CU-39).
| Sprint 4: stock e insumos (CU-20..24, CU-41) y alertas (CU-25..27, CU-50).
| Sprint 5: panel (CU-31), reportes y exportación (CU-32, CU-40, CU-48)
| y configuración de mensajería y alertas (CU-33, CU-34, CU-46, CU-47).
| Sprint 6: recuperar contraseña (CU-35), roles (CU-36), consulta de
| usuarios (CU-37) y cambio de contraseña (CU-38).
*/

// Invitados: pantalla de ingreso al sistema.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'mostrarFormulario'])->name('login');
    Route::post('/login', [LoginController::class, 'ingresar'])->name('login.intentar');

    // Recuperación de contraseña por correo (CU-35). Los nombres 'password.*'
    // son los que usa Laravel para armar el enlace del correo.
    Route::get('/recuperar-contrasena', [RecuperarContrasenaController::class, 'mostrarSolicitud'])->name('password.request');
    Route::post('/recuperar-contrasena', [RecuperarContrasenaController::class, 'enviarEnlace'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'mostrarRestablecer'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperarContrasenaController::class, 'restablecer'])->name('password.update');
});

// Usuarios autenticados.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'salir'])->name('logout');

    // Perfil propio y cambio de contraseña: los tres roles (CU-38).
    Route::get('perfil', [PerfilController::class, 'show'])->name('perfil.show');
    Route::put('perfil/contrasena', [PerfilController::class, 'cambiarContrasena'])->name('perfil.contrasena');

    // Panel principal de seguimiento (CU-31).
    Route::get('/', [PanelController::class, 'index'])->name('panel');

    // Consulta de pedidos: los tres roles (CU-10, CU-13 incluye al operario).
    Route::get('pedidos', [PedidoController::class, 'index'])->name('pedidos.index');

    // Producción: los tres roles (CU-14..17, CU-43..45, CU-49).
    Route::get('produccion', [ProduccionController::class, 'index'])->name('produccion.index');
    Route::post('pedidos/{pedido}/observaciones', [ProduccionController::class, 'registrarObservacion'])
        ->name('pedidos.observaciones.store');

    // Gestión de pedidos (alta/edición/cancelación): administrador y responsable.
    Route::middleware('rol:administrador,responsable')->group(function () {
        Route::get('pedidos/nuevo', [PedidoController::class, 'create'])->name('pedidos.create');
        Route::post('pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
        Route::get('pedidos/{pedido}/editar', [PedidoController::class, 'edit'])->name('pedidos.edit');
        Route::put('pedidos/{pedido}', [PedidoController::class, 'update'])->name('pedidos.update');
        Route::patch('pedidos/{pedido}/cancelar', [PedidoController::class, 'cancelar'])->name('pedidos.cancelar');

        // Entregas (CU-18, CU-19) y agenda del día (CU-39).
        Route::get('entregas', [EntregaController::class, 'index'])->name('entregas.index');
        Route::patch('pedidos/{pedido}/entregar', [EntregaController::class, 'registrar'])->name('entregas.registrar');
        Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');

        // Stock e insumos (CU-20..24, CU-41).
        Route::resource('insumos', InsumoController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
            ->parameters(['insumos' => 'insumo']);
        Route::post('insumos/{insumo}/movimientos', [InsumoController::class, 'registrarMovimiento'])
            ->name('insumos.movimientos.store');

        // Alertas (CU-27); el cierre es solo del administrador (CU-50).
        Route::get('alertas', [AlertaController::class, 'index'])->name('alertas.index');

        // Catálogo de tipos de prenda.
        Route::get('tipos-prenda', [TipoPrendaController::class, 'index'])->name('tiposPrenda.index');
        Route::post('tipos-prenda', [TipoPrendaController::class, 'store'])->name('tiposPrenda.store');
        Route::put('tipos-prenda/{tipoPrenda}', [TipoPrendaController::class, 'update'])->name('tiposPrenda.update');
        Route::patch('tipos-prenda/{tipoPrenda}/activo', [TipoPrendaController::class, 'alternarActivo'])->name('tiposPrenda.alternarActivo');

        // Recetas: lo que consume cada prenda al pasar a producción.
        Route::get('tipos-prenda/{tipoPrenda}/receta', [RecetaController::class, 'edit'])->name('recetas.edit');
        Route::put('tipos-prenda/{tipoPrenda}/receta', [RecetaController::class, 'update'])->name('recetas.update');

        // Reportes, exportación y estadísticas (CU-32, CU-40, CU-48).
        Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('reportes/estadisticas', [ReporteController::class, 'estadisticas'])->name('reportes.estadisticas');
        Route::get('reportes/imprimir', [ReporteController::class, 'imprimir'])->name('reportes.imprimir');
        Route::get('reportes/exportar', [ReporteController::class, 'exportar'])->name('reportes.exportar');

        // Gestión de clientes.
        Route::resource('clientes', ClienteController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
            ->parameters(['clientes' => 'cliente']);
    });

    // Detalle y cambio de estado: los tres roles (el detalle va después
    // de 'pedidos/nuevo' para que la ruta no capture "nuevo" como id).
    Route::get('pedidos/{pedido}', [PedidoController::class, 'show'])->name('pedidos.show');
    Route::patch('pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado'])->name('pedidos.cambiarEstado');

    // Gestión de usuarios y cierre de alertas: solo administrador.
    Route::middleware('rol:administrador')->group(function () {
        Route::patch('alertas/{alerta}/cerrar', [AlertaController::class, 'cerrar'])->name('alertas.cerrar');
        Route::resource('usuarios', UsuarioController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['usuarios' => 'usuario']);
        Route::patch('usuarios/{usuario}/activo', [UsuarioController::class, 'alternarActivo'])
            ->name('usuarios.alternarActivo');

        // Roles y permisos (CU-36).
        Route::get('roles', [RolController::class, 'index'])->name('roles.index');
        Route::patch('usuarios/{usuario}/rol', [UsuarioController::class, 'cambiarRol'])->name('usuarios.cambiarRol');

        // Configuración de mensajería y alertas (CU-33, CU-34, CU-46, CU-47).
        Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
        Route::post('configuracion/telegram', [ConfiguracionController::class, 'guardarTelegram'])->name('configuracion.telegram');
        Route::post('configuracion/alertas', [ConfiguracionController::class, 'guardarAlertas'])->name('configuracion.alertas');
        Route::post('configuracion/probar', [ConfiguracionController::class, 'probarEnvio'])->name('configuracion.probar');
    });
});
