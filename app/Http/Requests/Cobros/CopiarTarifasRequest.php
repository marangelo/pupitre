<?php

namespace App\Http\Requests\Cobros;

use Illuminate\Foundation\Http\FormRequest;

/** Copiar las tarifas de un año a otro (no sobrescribe las que ya existan en el destino). */
class CopiarTarifasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    public function rules(): array
    {
        return [
            'origen_id' => ['required', 'integer', 'exists:periodos_lectivos,id'],
            'destino_id' => ['required', 'integer', 'exists:periodos_lectivos,id', 'different:origen_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'origen_id.required' => 'Elige el año del que se copian las tarifas.',
            'origen_id.exists' => 'El año de origen no existe.',
            'destino_id.required' => 'Elige el año al que se copian.',
            'destino_id.exists' => 'El año de destino no existe.',
            'destino_id.different' => 'Elige un año distinto al de origen.',
        ];
    }
}
