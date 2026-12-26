<?php

namespace App\Http\Requests\Cobros;

use Illuminate\Foundation\Http\FormRequest;

/** Motivo obligatorio para anular un cargo o un recibo (se anulan, no se borran). */
class MotivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige el rol
    }

    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'max:100']];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribe el motivo de la anulación.',
            'motivo.max' => 'El motivo admite hasta 100 caracteres.',
        ];
    }

    public function motivo(): string
    {
        return trim($this->string('motivo'));
    }
}
