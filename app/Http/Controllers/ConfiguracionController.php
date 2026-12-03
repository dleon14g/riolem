<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Notificacion;
use App\Services\TelegramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configuración de mensajería y alertas automáticas
 * (CU-33, CU-34, CU-46, CU-47 y consulta de notificaciones enviadas).
 * Acceso exclusivo del administrador.
 */
class ConfiguracionController extends Controller
{
    /**
     * Pantalla de configuración con el estado de la conexión (CU-46).
     */
    public function index(TelegramService $telegram): View
    {
        $token = Configuracion::obtener(Configuracion::TELEGRAM_TOKEN);

        return view('configuracion.index', [
            // El token no se muestra completo: solo se indica si está cargado.
            'tokenCargado' => filled($token),
            'tokenEnmascarado' => filled($token) ? $this->enmascarar($token) : null,
            'chatId' => Configuracion::obtener(Configuracion::TELEGRAM_CHAT_ID),
            'telegramActivo' => Configuracion::activa(Configuracion::TELEGRAM_ACTIVO),
            'alertasStock' => Configuracion::activa(Configuracion::ALERTAS_STOCK_ACTIVA),
            'alertasPedidos' => Configuracion::activa(Configuracion::ALERTAS_PEDIDOS_ACTIVA),
            'horaRevision' => Configuracion::obtener(Configuracion::ALERTAS_HORA_REVISION),
            'estado' => filled($token) ? $telegram->estadoConexion() : null,
            'notificaciones' => Notificacion::with('alerta')->latest('id')->limit(15)->get(),
        ]);
    }

    /**
     * Guarda los datos de conexión con Telegram (CU-33).
     */
    public function guardarTelegram(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'token' => ['nullable', 'string', 'max:255'],
            'chat_id' => ['nullable', 'string', 'max:100'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'token.max' => 'El token no puede superar los 255 caracteres.',
            'chat_id.max' => 'El chat ID no puede superar los 100 caracteres.',
        ]);

        // El token solo se reemplaza si se cargó uno nuevo.
        if (filled($datos['token'] ?? null)) {
            Configuracion::guardar(Configuracion::TELEGRAM_TOKEN, trim($datos['token']));
        }

        Configuracion::guardar(Configuracion::TELEGRAM_CHAT_ID, trim((string) ($datos['chat_id'] ?? '')));
        Configuracion::guardar(Configuracion::TELEGRAM_ACTIVO, $request->boolean('activo') ? '1' : '0');

        return redirect()
            ->route('configuracion.index')
            ->with('estado', 'La configuración de mensajería fue guardada correctamente.');
    }

    /**
     * Guarda los parámetros de las alertas automáticas (CU-34).
     */
    public function guardarAlertas(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'hora_revision' => ['required', 'date_format:H:i'],
        ], [
            'hora_revision.required' => 'Indicá el horario de la revisión diaria.',
            'hora_revision.date_format' => 'El horario debe tener el formato HH:MM.',
        ]);

        Configuracion::guardar(Configuracion::ALERTAS_STOCK_ACTIVA, $request->boolean('stock') ? '1' : '0');
        Configuracion::guardar(Configuracion::ALERTAS_PEDIDOS_ACTIVA, $request->boolean('pedidos') ? '1' : '0');
        Configuracion::guardar(Configuracion::ALERTAS_HORA_REVISION, $datos['hora_revision']);

        return redirect()
            ->route('configuracion.index')
            ->with('estado', 'La configuración de alertas fue guardada correctamente.');
    }

    /**
     * Envía un mensaje de prueba a Telegram (CU-47).
     */
    public function probarEnvio(TelegramService $telegram): RedirectResponse
    {
        $resultado = $telegram->probarEnvio();

        if ($resultado['ok']) {
            $mensaje = 'El mensaje de prueba fue enviado correctamente.';

            // La prueba ignora el interruptor; se avisa si las automáticas están apagadas.
            if (! Configuracion::activa(Configuracion::TELEGRAM_ACTIVO)) {
                $mensaje .= ' Atención: las notificaciones automáticas están apagadas, así que las alertas no se van a enviar hasta que las actives.';
            }

            return redirect()
                ->route('configuracion.index')
                ->with('estado', $mensaje);
        }

        return redirect()
            ->route('configuracion.index')
            ->withErrors(['general' => 'No se pudo enviar el mensaje de prueba: '.$resultado['error']]);
    }

    /**
     * Muestra solo los últimos caracteres del token.
     */
    private function enmascarar(string $token): string
    {
        return str_repeat('•', 8).substr($token, -4);
    }
}
