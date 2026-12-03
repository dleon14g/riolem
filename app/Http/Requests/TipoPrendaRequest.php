<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación para alta y modificación de tipos de prenda.
 */
class TipoPrendaRequest extends FormRequest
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
        $tipoPrenda = $this->route('tipoPrenda');

        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('tipos_prenda', 'nombre')->ignore($tipoPrenda)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del tipo de prenda es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de prenda con ese nombre.',
            'nombre.max' => 'El nombre no puede superar los 100 caracteres.',
        ];
    }
}
