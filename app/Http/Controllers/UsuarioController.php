<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\GuardarUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gestión de usuarios del sistema (CU-03, CU-04, CU-05, CU-36, CU-37).
 * Acceso restringido al rol administrador mediante middleware 'rol'.
 */
class UsuarioController extends Controller
{
    /**
     * Listado y búsqueda de usuarios registrados (CU-37).
     */
    public function index(Request $request): View
    {
        $busqueda = $request->string('q')->trim()->toString();
        $rol = $request->string('rol')->toString();
        $estado = $request->string('estado')->toString();

        $usuarios = User::query()
            ->when($busqueda !== '', function ($consulta) use ($busqueda) {
                $consulta->where(function ($sub) use ($busqueda) {
                    $sub->where('name', 'like', "%{$busqueda}%")
                        ->orWhere('apellido', 'like', "%{$busqueda}%")
                        ->orWhere('email', 'like', "%{$busqueda}%");
                });
            })
            ->when(array_key_exists($rol, User::ROLES), fn ($c) => $c->where('rol', $rol))
            ->when($estado === 'activos', fn ($c) => $c->where('activo', true))
            ->when($estado === 'inactivos', fn ($c) => $c->where('activo', false))
            ->orderBy('apellido')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'busqueda' => $busqueda,
            'rol' => $rol,
            'estado' => $estado,
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Formulario de alta de usuario (CU-03).
     */
    public function create(): View
    {
        return view('usuarios.create', ['roles' => User::ROLES]);
    }

    /**
     * Registra un nuevo usuario (CU-03).
     */
    public function store(GuardarUsuarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['activo'] = true;

        User::create($datos);

        return redirect()
            ->route('usuarios.index')
            ->with('estado', 'El usuario fue creado correctamente.');
    }

    /**
     * Formulario de edición de usuario (CU-04).
     */
    public function edit(User $usuario): View
    {
        return view('usuarios.edit', [
            'usuario' => $usuario,
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Actualiza los datos de un usuario (CU-04).
     */
    public function update(ActualizarUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->validated();

        $error = $this->validarCambioDeRol($usuario, $datos['rol'], $request->user());
        if ($error !== null) {
            return back()->withInput()->withErrors(['rol' => $error]);
        }

        // La contraseña solo se actualiza si se completó el campo.
        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        $usuario->update($datos);

        return redirect()
            ->route('usuarios.index')
            ->with('estado', 'El usuario fue modificado correctamente.');
    }

    /**
     * Activa o desactiva el acceso de un usuario (CU-05).
     */
    public function alternarActivo(Request $request, User $usuario): RedirectResponse
    {
        // Un administrador no puede desactivarse a sí mismo.
        if ($usuario->is($request->user())) {
            return redirect()
                ->route('usuarios.index')
                ->withErrors(['usuario' => 'No podés desactivar tu propio usuario.']);
        }

        // Siempre tiene que quedar al menos un administrador activo.
        if ($usuario->activo && $usuario->esAdministrador() && $this->otrosAdministradoresActivos($usuario) === 0) {
            return redirect()
                ->route('usuarios.index')
                ->withErrors(['usuario' => 'No se puede desactivar al último administrador activo del sistema.']);
        }

        $usuario->update(['activo' => ! $usuario->activo]);

        $mensaje = $usuario->activo
            ? 'El usuario fue activado correctamente.'
            : 'El usuario fue desactivado correctamente.';

        return redirect()->route('usuarios.index')->with('estado', $mensaje);
    }

    /**
     * Cambia el rol de un usuario desde la pantalla de roles (CU-36).
     */
    public function cambiarRol(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate([
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
        ], [
            'rol.required' => 'Seleccioná un rol.',
            'rol.in' => 'El rol seleccionado no es válido.',
        ]);

        if ($datos['rol'] === $usuario->rol) {
            return redirect()->route('roles.index');
        }

        $error = $this->validarCambioDeRol($usuario, $datos['rol'], $request->user());
        if ($error !== null) {
            return redirect()->route('roles.index')->withErrors(['usuario' => $error]);
        }

        $rolAnterior = $usuario->etiquetaRol();
        $usuario->update(['rol' => $datos['rol']]);

        return redirect()
            ->route('roles.index')
            ->with('estado', "{$usuario->nombreCompleto()} pasó de {$rolAnterior} a {$usuario->etiquetaRol()}.");
    }

    /**
     * Reglas de negocio para cambiar un rol (flujo alterno de CU-36).
     * Devuelve el mensaje de error, o null si el cambio es válido.
     */
    private function validarCambioDeRol(User $usuario, string $nuevoRol, User $actor): ?string
    {
        if ($nuevoRol === $usuario->rol) {
            return null;
        }

        // Evita que un administrador se quite el acceso a sí mismo.
        if ($usuario->is($actor)) {
            return 'No podés cambiar tu propio rol. Pedíselo a otro administrador.';
        }

        if ($usuario->esAdministrador() && $usuario->activo && $this->otrosAdministradoresActivos($usuario) === 0) {
            return 'No se puede quitar el rol al último administrador activo del sistema.';
        }

        return null;
    }

    /**
     * Cantidad de administradores activos sin contar al usuario indicado.
     */
    private function otrosAdministradoresActivos(User $usuario): int
    {
        return User::query()
            ->where('rol', User::ROL_ADMINISTRADOR)
            ->where('activo', true)
            ->whereKeyNot($usuario->getKey())
            ->count();
    }
}
