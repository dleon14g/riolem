<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

/**
 * Administración de roles de usuario (CU-36).
 *
 * Los roles del sistema son fijos (RQ01); esta pantalla muestra qué puede
 * hacer cada uno y permite reasignar el rol de cada usuario.
 */
class RolController extends Controller
{
    /**
     * Matriz de permisos por módulo. Refleja las restricciones aplicadas
     * en routes/web.php mediante el middleware 'rol'.
     *
     * @var array<string, array<int, string>>
     */
    public const PERMISOS = [
        'Panel principal' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE, User::ROL_OPERARIO],
        'Consultar pedidos y su historial' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE, User::ROL_OPERARIO],
        'Producción: iniciar, pausar, reanudar, finalizar y observaciones' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE, User::ROL_OPERARIO],
        'Registrar, modificar y cancelar pedidos' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Registrar entregas y consultar la agenda' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Clientes' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Stock, insumos y tipos de prenda' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Ver alertas' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Reportes, exportación y estadísticas' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE],
        'Cerrar alertas' => [User::ROL_ADMINISTRADOR],
        'Usuarios y roles' => [User::ROL_ADMINISTRADOR],
        'Configuración de mensajería y alertas' => [User::ROL_ADMINISTRADOR],
        'Cambiar la propia contraseña' => [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE, User::ROL_OPERARIO],
    ];

    public function index(): View
    {
        $usuarios = User::query()
            ->orderByRaw("field(rol, 'administrador', 'responsable', 'operario')")
            ->orderBy('apellido')
            ->orderBy('name')
            ->get();

        return view('roles.index', [
            'roles' => User::ROLES,
            'permisos' => self::PERMISOS,
            'usuarios' => $usuarios,
            'cantidadPorRol' => $usuarios->where('activo', true)->countBy('rol'),
        ]);
    }
}
