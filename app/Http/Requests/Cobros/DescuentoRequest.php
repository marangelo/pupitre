<?php

namespace App\Http\Requests\Cobros;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Descuento (beca o rebaja) de un cargo: 0 ≤ descuento ≤ monto (chk_cargo_descuento).
 * Que no deje el saldo negativo lo valida AjustesCargo con el cargo bloqueado.
 */
class DescuentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('descuento'))) {
            $this->merge(['descuento' => str_replace([',', ' '], '', $this->input('descuento'))]);
        }
    }

    public function rules(): array
    {
        $cargo = $this->route('cargo');

        return ['descuento' => ['required', 'numeric', 'min:0', 'max:'.$cargo->monto, 'decimal:0,2']];
    }

    public function messages(): array
    {
        return [
            'descuento.required' => 'Escribe el descuento (0 para quitarlo).',
            'descuento.numeric' => 'Escribe un monto válido.',
            'descuento.min' => 'El descuento no puede ser negativo.',
            'descuento.max' => 'El descuento no puede ser mayor que el monto del cargo ('.dinero($this->route('cargo')->monto).').',
            'descuento.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }
}
