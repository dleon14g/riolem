<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de un pedido: una prenda con talle, color y cantidad.
 */
#[Fillable(['pedido_id', 'tipo_prenda_id', 'tela_id', 'tela_cliente', 'talle', 'color', 'cantidad'])]
class PedidoItem extends Model
{
    protected $table = 'pedido_items';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tela_cliente' => 'boolean',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function tipoPrenda(): BelongsTo
    {
        return $this->belongsTo(TipoPrenda::class, 'tipo_prenda_id');
    }

    /**
     * Tela elegida para la línea (insumo de categoría Tela).
     */
    public function tela(): BelongsTo
    {
        return $this->belongsTo(Insumo::class, 'tela_id');
    }

    /**
     * Tela para mostrar en pantalla.
     */
    public function etiquetaTela(): string
    {
        return $this->tela_cliente ? 'La trae el cliente' : ($this->tela->nombre ?? '—');
    }

    /**
     * Descripción corta de la línea para listados e historial.
     */
    public function descripcion(): string
    {
        $partes = [$this->cantidad.'× '.($this->tipoPrenda->nombre ?? 'prenda')];

        if ($this->talle) {
            $partes[] = 'talle '.$this->talle;
        }
        if ($this->color) {
            $partes[] = $this->color;
        }

        return implode(', ', $partes);
    }
}
