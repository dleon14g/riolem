<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Perfil del usuario autenticado y cambio de contraseña (CU-38).
 * Disponible para los tres roles.
 */
class PerfilController extends Controller
{
    /**
     * Datos del usuario y formulario de cambio de contraseña.
     */
    public function show(Request $request): View
    {
        return view('perfil.show', ['usuario' => $request->user()]);
    }

    /**
     * Cambia la contraseña validando primero la actual (CU-38).
     */
    public function cambiarContrasena(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'contrasena_actual' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:contrasena_actual'],
        ], [
            'contrasena_actual.required' => 'Ingresá tu contraseña actual.',
            'contrasena_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.required' => 'Ingresá la nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
            'password.different' => 'La nueva contraseña tiene que ser distinta de la actual.',
        ]);

        // El cast 'hashed' del modelo cifra la contraseña al guardarla.
        $request->user()->update(['password' => $datos['password']]);

        return redirect()
            ->route('perfil.show')
            ->with('estado', 'Tu contraseña fue actualizada correctamente.');
    }
}
