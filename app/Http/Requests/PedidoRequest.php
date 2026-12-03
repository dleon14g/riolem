<?php

namespace App\Http\Requests;

use App\Models\Insumo;
use App\Models\TipoPrenda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validación para alta y modificación de pedidos (CU-09, CU-11).
 */
class PedidoRequest extends FormRequest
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
            'cliente_id' => ['required', Rule::exists('clientes', 'id')],
            'fecha_estimada_entrega' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipo_prenda_id' => ['required', Rule::exists('tipos_prenda', 'id')],
            'items.*.tela' => ['nullable', 'string'], // id de una tela o 'cliente'
            'items.*.talle' => ['nullable', 'string', 'max:20'],
            'items.*.color' => ['nullable', 'string', 'max:50'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * La tela es obligatoria en las prendas que llevan tela, y tiene que ser
     * un insumo de categoría Tela o "La trae el cliente".
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $items = $this->input('items', []);
                if (! is_array($items) || $validator->errors()->has('items.*')) {
                    return;
                }

                $tipos = TipoPrenda::whereIn('id', collect($items)->pluck('tipo_prenda_id')->filter())->get()->keyBy('id');
                $telas = Insumo::telas()->pluck('id')->map(fn ($id) => (string) $id)->all();

                foreach ($items as $indice => $item) {
                    $tela = (string) ($item['tela'] ?? '');
                    $tipo = $tipos[$item['tipo_prenda_id'] ?? null] ?? null;

                    if ($tela === '' && $tipo?->llevaTela()) {
                        $validator->errors()->add("items.{$indice}.tela", 'Elegí la tela en todas las líneas (o "La trae el cliente").');
                    } elseif ($tela !== '' && $tela !== 'cliente' && ! in_array($tela, $telas, true)) {
                        $validator->errors()->add("items.{$indice}.tela", 'Alguna de las telas seleccionadas no es válida.');
                    }
                }
            },
        ];
    }

    /**
     * Líneas validadas listas para guardar: el campo 'tela' del formulario
     * se separa en tela_id y tela_cliente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function lineas(): array
    {
        return collect($this->validated('items'))->map(function (array $item) {
            $tela = (string) ($item['tela'] ?? '');
            unset($item['tela']);

            return $item + [
                'tela_id' => $tela !== '' && $tela !== 'cliente' ? (int) $tela : null,
                'tela_cliente' => $tela === 'cliente',
            ];
        })->values()->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Seleccioná el cliente del pedido.',
            'cliente_id.exists' => 'El cliente seleccionado no existe.',
            'fecha_estimada_entrega.required' => 'Ingresá la fecha estimada de entrega.',
            'fecha_estimada_entrega.date' => 'La fecha estimada no es válida.',
            'items.required' => 'El pedido debe tener al menos una prenda.',
            'items.min' => 'El pedido debe tener al menos una prenda.',
            'items.*.tipo_prenda_id.required' => 'Seleccioná el tipo de prenda en todas las líneas.',
            'items.*.tipo_prenda_id.exists' => 'Alguno de los tipos de prenda seleccionados no es válido.',
            'items.*.cantidad.required' => 'Ingresá la cantidad en todas las líneas.',
            'items.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'items.*.cantidad.min' => 'La cantidad mínima por línea es 1.',
            'observaciones.max' => 'Las observaciones no pueden superar los 2000 caracteres.',
        ];
    }
}
