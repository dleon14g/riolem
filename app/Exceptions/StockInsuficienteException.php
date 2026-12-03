<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * No alcanza el stock de uno o más insumos para cubrir la receta de un pedido.
 */
class StockInsuficienteException extends RuntimeException
{
    /**
     * @param  array<int, string>  $faltantes  Detalle legible de cada insumo que falta.
     */
    public function __construct(public readonly array $faltantes)
    {
        parent::__construct('No hay stock suficiente para este pedido: '.implode('; ', $faltantes).'.');
    }
}
