<?php

namespace App\Http\Requests;

use App\Models\Insumo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de la receta de un tipo de prenda: metros de tela por unidad
 * y avíos (cualquier insumo que no sea tela) con su cantidad por unidad.
 */
class RecetaRequest extends FormRequest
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
            'metros_tela' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'avios' => ['nullable', 'array'],
            'avios.*.insumo_id' => [
                'required',
                'distinct',
                Rule::exists('insumos', 'id')->where(fn ($consulta) => $consulta->where('categoria', '!=', Insumo::CATEGORIA_TELA)->orWhereNull('categoria')),
            ],
            'avios.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:99999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metros_tela.numeric' => 'Los metros de tela deben ser un número.',
            'metros_tela.min' => 'Los metros de tela no pueden ser negativos.',
            'metros_tela.max' => 'Los metros de tela no pueden superar 999.',
            'avios.*.insumo_id.required' => 'Elegí el insumo en todas las líneas (o quitá las que sobran).',
            'avios.*.insumo_id.distinct' => 'Hay un insumo repetido: cargalo una sola vez con la cantidad total.',
            'avios.*.insumo_id.exists' => 'Alguno de los insumos elegidos no es válido. La tela no va acá: se elige en cada pedido.',
            'avios.*.cantidad.required' => 'Ingresá la cantidad en todas las líneas.',
            'avios.*.cantidad.numeric' => 'La cantidad debe ser un número.',
            'avios.*.cantidad.gt' => 'La cantidad tiene que ser mayor a 0.',
            'avios.*.cantidad.max' => 'La cantidad es demasiado grande.',
        ];
    }
}
