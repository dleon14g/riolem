<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Autenticación de usuarios (CU-01 Ingresar al sistema, CU-02 Cerrar sesión).
 */
class LoginController extends Controller
{
    /**
     * Muestra la pantalla de inicio de sesión.
     */
    public function mostrarFormulario(): View
    {
        return view('auth.login');
    }

    /**
     * Valida las credenciales e inicia la sesión (CU-01).
     */
    public function ingresar(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Ingresá tu correo electrónico.',
            'email.email' => 'El correo electrónico no es válido.',
            'password.required' => 'Ingresá tu contraseña.',
        ]);

        $recordarme = $request->boolean('recordarme');

        // Solo pueden ingresar usuarios activos (CU-05).
        if (Auth::attempt($credenciales + ['activo' => true], $recordarme)) {
            $request->session()->regenerate();

            return redirect()->intended(route('panel'));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Las credenciales son inválidas o el usuario está inactivo.']);
    }

    /**
     * Finaliza la sesión activa (CU-02).
     */
    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('estado', 'Cerraste sesión correctamente.');
    }
}
