<?php

namespace App\Http\Requests\Matricula;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Relevo de docente (materia o guía): quién entra, desde qué día y por qué sale el actual. */
class RelevoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'docente_id' => ['required', 'integer', Rule::exists('docentes', 'id')->where('activo', 1)],
            'fecha' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['docente_id' => 'docente que entra', 'fecha' => 'fecha del relevo', 'motivo' => 'motivo'];
    }

    public function messages(): array
    {
        return ['docente_id.exists' => 'Elige un docente activo.'];
    }
}
