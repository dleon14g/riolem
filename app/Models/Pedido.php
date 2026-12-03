<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pedido del taller textil (RQ03).
 */
#[Fillable(['cliente_id', 'user_id', 'fecha_estimada_entrega', 'fecha_entrega', 'estado', 'observaciones'])]
class Pedido extends Model
{
    protected $table = 'pedidos';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_EN_PRODUCCION = 'en_produccion';
    public const ESTADO_PAUSADO = 'pausado';
    public const ESTADO_FINALIZADO = 'finalizado';
    public const ESTADO_ENTREGADO = 'entregado';
    public const ESTADO_CANCELADO = 'cancelado';

    /**
     * Estados con su etiqueta visible.
     *
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_PENDIENTE => 'Pendiente',
        self::ESTADO_EN_PRODUCCION => 'En producción',
        self::ESTADO_PAUSADO => 'Pausado',
        self::ESTADO_FINALIZADO => 'Finalizado',
        self::ESTADO_ENTREGADO => 'Entregado',
        self::ESTADO_CANCELADO => 'Cancelado',
    ];

    /**
     * Transiciones de estado válidas (CU-13).
     * Cancelado se maneja aparte mediante CU-12 (cancelar pedido).
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSICIONES = [
        self::ESTADO_PENDIENTE => [self::ESTADO_EN_PRODUCCION],
        self::ESTADO_EN_PRODUCCION => [self::ESTADO_PAUSADO, self::ESTADO_FINALIZADO],
        self::ESTADO_PAUSADO => [self::ESTADO_EN_PRODUCCION],
        self::ESTADO_FINALIZADO => [self::ESTADO_ENTREGADO],
        self::ESTADO_ENTREGADO => [],
        self::ESTADO_CANCELADO => [],
    ];

    /**
     * Clases de badge Bootstrap por estado.
     *
     * @var array<string, string>
     */
    public const BADGES = [
        self::ESTADO_PENDIENTE => 'text-bg-secondary',
        self::ESTADO_EN_PRODUCCION => 'text-bg-primary',
        self::ESTADO_PAUSADO => 'text-bg-warning',
        self::ESTADO_FINALIZADO => 'text-bg-info',
        self::ESTADO_ENTREGADO => 'text-bg-success',
        self::ESTADO_CANCELADO => 'text-bg-dark',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_estimada_entrega' => 'date',
            'fecha_entrega' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Usuario que registró el pedido.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(PedidoHistorial::class)->latest('id');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    /**
     * Consumos y devoluciones de insumos generados por este pedido.
     */
    public function movimientosStock(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    /**
     * ¿El pedido ya tiene los insumos descontados del stock? Se descuentan
     * al pasar a producción y se devuelven si se cancela.
     */
    public function consumeStock(): bool
    {
        return in_array($this->estado, [self::ESTADO_EN_PRODUCCION, self::ESTADO_PAUSADO], true);
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function badgeEstado(): string
    {
        return self::BADGES[$this->estado] ?? 'text-bg-secondary';
    }

    /**
     * Cantidad total de prendas del pedido.
     */
    public function cantidadTotal(): int
    {
        return (int) $this->items->sum('cantidad');
    }

    /**
     * Un pedido está demorado si superó la fecha estimada sin estar
     * finalizado, entregado ni cancelado (RQ03, CU-26/42).
     */
    public function estaDemorado(): bool
    {
        return in_array($this->estado, self::estadosAbiertos(), true)
            && $this->fecha_estimada_entrega !== null
            && $this->fecha_estimada_entrega->isBefore(today());
    }

    /**
     * ¿El pedido todavía puede modificarse o cancelarse?
     */
    public function estaAbierto(): bool
    {
        return in_array($this->estado, self::estadosAbiertos(), true);
    }

    /**
     * Estados posibles a los que puede pasar este pedido (CU-13).
     *
     * @return array<int, string>
     */
    public function estadosSiguientes(): array
    {
        return self::TRANSICIONES[$this->estado] ?? [];
    }

    /**
     * Estados considerados "en curso".
     *
     * @return array<int, string>
     */
    public static function estadosAbiertos(): array
    {
        return [self::ESTADO_PENDIENTE, self::ESTADO_EN_PRODUCCION, self::ESTADO_PAUSADO];
    }

    /**
     * Registra una entrada en el historial del pedido (CU-29).
     */
    public function registrarHistorial(?User $usuario, string $descripcion, ?string $estadoAnterior = null, ?string $estadoNuevo = null): PedidoHistorial
    {
        return $this->historiales()->create([
            'user_id' => $usuario?->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'descripcion' => $descripcion,
        ]);
    }

    /**
     * Filtro de búsqueda por cliente o número de pedido (CU-30, RQ10).
     */
    public function scopeBuscar(Builder $consulta, ?string $termino): Builder
    {
        if (blank($termino)) {
            return $consulta;
        }

        return $consulta->where(function (Builder $sub) use ($termino) {
            if (ctype_digit($termino)) {
                $sub->orWhere('id', (int) $termino);
            }
            $sub->orWhereHas('cliente', function (Builder $c) use ($termino) {
                $c->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('apellido', 'like', "%{$termino}%");
            });
        });
    }

    /**
     * Solo pedidos demorados (CU-42).
     */
    public function scopeDemorados(Builder $consulta): Builder
    {
        return $consulta->whereIn('estado', self::estadosAbiertos())
            ->whereDate('fecha_estimada_entrega', '<', today());
    }
}
