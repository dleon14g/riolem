<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Configuracion;
use App\Models\Notificacion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Integración con la API de bots de Telegram (RQ08, CU-28, CU-46, CU-47).
 *
 * Cada envío —exitoso o fallido— queda registrado en la tabla de
 * notificaciones para poder consultarlo desde la configuración.
 */
class TelegramService
{
    private const URL_BASE = 'https://api.telegram.org/bot';

    private const SEGUNDOS_ESPERA = 10;

    /**
     * Envía un mensaje al chat configurado y registra el resultado.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function enviar(string $mensaje, ?Alerta $alerta = null): array
    {
        $token = Configuracion::obtener(Configuracion::TELEGRAM_TOKEN);
        $chatId = Configuracion::obtener(Configuracion::TELEGRAM_CHAT_ID);

        if (blank($token) || blank($chatId)) {
            return $this->registrar($mensaje, $chatId, false, 'La mensajería no está configurada.', $alerta);
        }

        try {
            $respuesta = Http::timeout(self::SEGUNDOS_ESPERA)
                ->asForm()
                ->post(self::URL_BASE.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $mensaje,
                    'parse_mode' => 'HTML',
                ]);

            if ($respuesta->successful() && $respuesta->json('ok') === true) {
                return $this->registrar($mensaje, $chatId, true, null, $alerta);
            }

            $error = $respuesta->json('description') ?? 'Respuesta inesperada de Telegram (HTTP '.$respuesta->status().').';

            return $this->registrar($mensaje, $chatId, false, $error, $alerta);
        } catch (Throwable $excepcion) {
            Log::warning('Riolem: falló el envío por Telegram.', ['error' => $excepcion->getMessage()]);

            return $this->registrar($mensaje, $chatId, false, 'No se pudo conectar con Telegram: '.$excepcion->getMessage(), $alerta);
        }
    }

    /**
     * Envía la notificación correspondiente a una alerta, si la mensajería
     * está habilitada (CU-28).
     */
    public function notificarAlerta(Alerta $alerta): void
    {
        if (! Configuracion::activa(Configuracion::TELEGRAM_ACTIVO)) {
            return;
        }

        $titulo = $alerta->tipo === Alerta::TIPO_STOCK_BAJO
            ? '📦 <b>Stock bajo</b>'
            : '⏰ <b>Pedido demorado</b>';

        $this->enviar($titulo."\n".e($alerta->detalle), $alerta);
    }

    /**
     * Envía un mensaje de prueba (CU-47).
     *
     * @return array{ok: bool, error: ?string}
     */
    public function probarEnvio(): array
    {
        return $this->enviar(
            "✅ <b>Riolem</b>\nMensaje de prueba enviado el ".now()->format('d/m/Y H:i').'. La conexión funciona correctamente.'
        );
    }

    /**
     * Consulta el estado de la conexión con Telegram (CU-46).
     *
     * @return array{configurado: bool, ok: bool, bot: ?string, error: ?string}
     */
    public function estadoConexion(): array
    {
        $token = Configuracion::obtener(Configuracion::TELEGRAM_TOKEN);

        if (blank($token)) {
            return ['configurado' => false, 'ok' => false, 'bot' => null, 'error' => 'Todavía no cargaste el token del bot.'];
        }

        try {
            $respuesta = Http::timeout(self::SEGUNDOS_ESPERA)->get(self::URL_BASE.$token.'/getMe');

            if ($respuesta->successful() && $respuesta->json('ok') === true) {
                return [
                    'configurado' => true,
                    'ok' => true,
                    'bot' => '@'.$respuesta->json('result.username'),
                    'error' => null,
                ];
            }

            return [
                'configurado' => true,
                'ok' => false,
                'bot' => null,
                'error' => $respuesta->json('description') ?? 'El token no es válido.',
            ];
        } catch (Throwable $excepcion) {
            return [
                'configurado' => true,
                'ok' => false,
                'bot' => null,
                'error' => 'No se pudo conectar con Telegram: '.$excepcion->getMessage(),
            ];
        }
    }

    /**
     * Deja constancia del envío en la tabla de notificaciones.
     *
     * @return array{ok: bool, error: ?string}
     */
    private function registrar(string $mensaje, ?string $destino, bool $ok, ?string $error, ?Alerta $alerta = null): array
    {
        Notificacion::create([
            'alerta_id' => $alerta?->id,
            'canal' => 'telegram',
            'destino' => $destino,
            'mensaje' => strip_tags($mensaje),
            'estado' => $ok ? Notificacion::ESTADO_ENVIADA : Notificacion::ESTADO_ERROR,
            'error' => $error,
        ]);

        return ['ok' => $ok, 'error' => $error];
    }
}
