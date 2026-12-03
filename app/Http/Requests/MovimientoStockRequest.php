<?php

namespace App\Http\Requests;

use App\Models\MovimientoStock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación para ingresos y egresos de stock (CU-23, CU-24).
 */
class MovimientoStockRequest extends FormRequest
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
            'tipo' => ['required', Rule::in([MovimientoStock::TIPO_INGRESO, MovimientoStock::TIPO_EGRESO])],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Indicá si es un ingreso o un egreso.',
            'tipo.in' => 'El tipo de movimiento no es válido.',
            'cantidad.required' => 'Ingresá la cantidad del movimiento.',
            'cantidad.numeric' => 'La cantidad debe ser un número.',
            'cantidad.gt' => 'La cantidad debe ser mayor a cero.',
        ];
    }
}
