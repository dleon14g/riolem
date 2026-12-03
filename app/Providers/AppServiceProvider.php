<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Correo de recuperación de contraseña en español (CU-35).
        ResetPassword::toMailUsing(function (object $usuario, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $usuario->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Riolem — Restablecer contraseña')
                ->greeting('Hola, '.$usuario->name)
                ->line('Recibimos un pedido para restablecer la contraseña de tu cuenta en Riolem.')
                ->action('Restablecer contraseña', $url)
                ->line('El enlace vence en '.config('auth.passwords.users.expire').' minutos.')
                ->line('Si no lo pediste vos, ignorá este correo: tu contraseña no cambia.')
                ->salutation('Riolem — Gestión del taller textil');
        });
    }
}
