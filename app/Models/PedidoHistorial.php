<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada del historial de cambios de un pedido (CU-29).
 */
#[Fillable(['pedido_id', 'user_id', 'estado_anterior', 'estado_nuevo', 'descripcion'])]
class PedidoHistorial extends Model
{
    protected $table = 'pedido_historiales';

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
