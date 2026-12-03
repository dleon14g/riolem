<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación para alta y modificación de insumos (CU-20, CU-21, CU-41).
 */
class InsumoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso ya está restringido por el middleware 'rol'.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'unidad' => ['nullable', 'string', 'max:20'],
            'cantidad_disponible' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del insumo es obligatorio.',
            'cantidad_disponible.required' => 'Ingresá la cantidad disponible (puede ser 0).',
            'cantidad_disponible.numeric' => 'La cantidad disponible debe ser un número.',
            'cantidad_disponible.min' => 'La cantidad disponible no puede ser negativa.',
            'stock_minimo.required' => 'Ingresá el stock mínimo (0 desactiva la alerta).',
            'stock_minimo.numeric' => 'El stock mínimo debe ser un número.',
            'stock_minimo.min' => 'El stock mínimo no puede ser negativo.',
        ];
    }
}
