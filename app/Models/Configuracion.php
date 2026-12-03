<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Configuración general del sistema en pares clave/valor (CU-33, CU-34).
 *
 * Los valores sensibles (el token del bot) se guardan cifrados con la
 * APP_KEY de Laravel para que no queden legibles en la base de datos.
 */
#[Fillable(['clave', 'valor'])]
class Configuracion extends Model
{
    protected $table = 'configuraciones';

    /** Claves usadas por el sistema. */
    public const TELEGRAM_TOKEN = 'telegram.token';
    public const TELEGRAM_CHAT_ID = 'telegram.chat_id';
    public const TELEGRAM_ACTIVO = 'telegram.activo';
    public const ALERTAS_STOCK_ACTIVA = 'alertas.stock.activa';
    public const ALERTAS_PEDIDOS_ACTIVA = 'alertas.pedidos.activa';
    public const ALERTAS_HORA_REVISION = 'alertas.hora_revision';

    /** Claves cuyo valor se guarda cifrado. */
    private const CLAVES_CIFRADAS = [self::TELEGRAM_TOKEN];

    /** Valores por defecto cuando la clave todavía no fue configurada. */
    private const VALORES_POR_DEFECTO = [
        self::TELEGRAM_ACTIVO => '0',
        self::ALERTAS_STOCK_ACTIVA => '1',
        self::ALERTAS_PEDIDOS_ACTIVA => '1',
        self::ALERTAS_HORA_REVISION => '08:00',
    ];

    /**
     * Devuelve el valor de una clave (descifrado si corresponde).
     */
    public static function obtener(string $clave, ?string $porDefecto = null): ?string
    {
        $valor = Cache::rememberForever(self::claveCache($clave), function () use ($clave) {
            return self::query()->where('clave', $clave)->value('valor');
        });

        if ($valor === null || $valor === '') {
            return $porDefecto ?? self::VALORES_POR_DEFECTO[$clave] ?? null;
        }

        if (in_array($clave, self::CLAVES_CIFRADAS, true)) {
            try {
                return Crypt::decryptString($valor);
            } catch (Throwable) {
                // Si cambió la APP_KEY el valor ya no se puede recuperar.
                return null;
            }
        }

        return $valor;
    }

    /**
     * Devuelve el valor de una clave como booleano.
     */
    public static function activa(string $clave): bool
    {
        return (string) self::obtener($clave) === '1';
    }

    /**
     * Guarda (o actualiza) el valor de una clave.
     */
    public static function guardar(string $clave, ?string $valor): void
    {
        if ($valor !== null && $valor !== '' && in_array($clave, self::CLAVES_CIFRADAS, true)) {
            $valor = Crypt::encryptString($valor);
        }

        self::updateOrCreate(['clave' => $clave], ['valor' => $valor]);

        Cache::forget(self::claveCache($clave));
    }

    /**
     * ¿Está configurada y habilitada la mensajería? (CU-46)
     */
    public static function telegramConfigurado(): bool
    {
        return filled(self::obtener(self::TELEGRAM_TOKEN))
            && filled(self::obtener(self::TELEGRAM_CHAT_ID));
    }

    private static function claveCache(string $clave): string
    {
        return 'configuracion:'.$clave;
    }
}
