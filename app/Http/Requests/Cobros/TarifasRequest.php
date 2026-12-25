<?php

namespace App\Http\Requests\Cobros;

use Illuminate\Foundation\Http\FormRequest;

/** Tabla de tarifas de un año: montos[grado_id][concepto_id]. Vacío = sin tarifa. monto ≥ 0 (chk_tarifa_monto). */
class TarifasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    protected function prepareForValidation(): void
    {
        // Acepta "1,250.00": quita las comas de miles.
        $montos = $this->input('montos', []);
        if (is_array($montos)) {
            array_walk_recursive($montos, function (&$v) {
                $v = is_string($v) ? str_replace([',', ' '], '', $v) : $v;
            });
            $this->merge(['montos' => $montos]);
        }
    }

    public function rules(): array
    {
        return [
            'periodo_id' => ['required', 'integer', 'exists:periodos_lectivos,id'],
            'montos' => ['array'],
            'montos.*' => ['array'],
            'montos.*.*' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_id.required' => 'Elige el año lectivo.',
            'periodo_id.exists' => 'El año lectivo no existe.',
            'montos.*.*.numeric' => 'Escribe un monto válido.',
            'montos.*.*.min' => 'El monto no puede ser negativo.',
            'montos.*.*.max' => 'El monto es demasiado grande.',
            'montos.*.*.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }
}
