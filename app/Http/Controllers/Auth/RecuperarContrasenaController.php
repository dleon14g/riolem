<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Recuperación de contraseña por correo electrónico (CU-35).
 *
 * Usa el mecanismo estándar de Laravel: se genera un token de un solo uso,
 * se guarda en la tabla password_reset_tokens y se envía un enlace que
 * vence a los 60 minutos.
 */
class RecuperarContrasenaController extends Controller
{
    /**
     * Formulario para pedir el enlace de recuperación.
     */
    public function mostrarSolicitud(): View
    {
        return view('auth.recuperar');
    }

    /**
     * Envía el enlace de recuperación al correo indicado.
     *
     * Por seguridad, el mensaje es el mismo exista o no el usuario, para no
     * revelar qué correos están registrados en el sistema.
     */
    public function enviarEnlace(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Ingresá tu correo electrónico.',
            'email.email' => 'El correo electrónico no es válido.',
        ]);

        // Solo los usuarios activos pueden recuperar el acceso (CU-05).
        $estado = Password::sendResetLink([
            'email' => $datos['email'],
            'activo' => true,
        ]);

        if ($estado === Password::RESET_THROTTLED) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Ya te enviamos un enlace hace un momento. Esperá unos minutos antes de pedir otro.']);
        }

        return back()->with(
            'estado',
            'Si el correo pertenece a un usuario activo, te enviamos un enlace para restablecer la contraseña. Revisá tu bandeja de entrada.'
        );
    }

    /**
     * Formulario para elegir la nueva contraseña (llega desde el enlace del correo).
     */
    public function mostrarRestablecer(Request $request, string $token): View
    {
        return view('auth.restablecer', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    /**
     * Guarda la nueva contraseña si el token es válido.
     */
    public function restablecer(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Ingresá tu correo electrónico.',
            'email.email' => 'El correo electrónico no es válido.',
            'password.required' => 'Ingresá la nueva contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $usuario, string $password) {
                // El cast 'hashed' del modelo cifra la contraseña al guardarla.
                $usuario->forceFill(['password' => $password])
                    ->setRememberToken(Str::random(60));

                $usuario->save();

                event(new PasswordReset($usuario));
            }
        );

        if ($estado === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('estado', 'Tu contraseña fue restablecida. Ya podés ingresar con la nueva.');
        }

        $mensaje = match ($estado) {
            Password::INVALID_TOKEN => 'El enlace no es válido o ya venció. Pedí uno nuevo.',
            Password::INVALID_USER => 'No encontramos un usuario con ese correo electrónico.',
            default => 'No fue posible restablecer la contraseña. Intentá nuevamente.',
        };

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $mensaje]);
    }
}
