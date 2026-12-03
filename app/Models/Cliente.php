<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente del taller textil (RQ02).
 */
#[Fillable(['nombre', 'apellido', 'telefono', 'direccion', 'observaciones'])]
class Cliente extends Model
{
    protected $table = 'clientes';

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class)->latest('id');
    }

    /**
     * Nombre y apellido concatenados para mostrar en pantalla.
     */
    public function nombreCompleto(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }

    /**
     * Filtro de búsqueda por nombre, apellido o teléfono (CU-08, RQ10).
     */
    public function scopeBuscar(Builder $consulta, ?string $termino): Builder
    {
        if (blank($termino)) {
            return $consulta;
        }

        return $consulta->where(function (Builder $sub) use ($termino) {
            $sub->where('nombre', 'like', "%{$termino}%")
                ->orWhere('apellido', 'like', "%{$termino}%")
                ->orWhere('telefono', 'like', "%{$termino}%");
        });
    }
}
