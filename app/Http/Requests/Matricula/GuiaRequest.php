<?php

namespace App\Http\Requests\Matricula;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Docente guía para una sección que no lo tiene. Con guía vigente se hace un relevo. */
class GuiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'docente_id' => ['required', 'integer', Rule::exists('docentes', 'id')->where('activo', 1)],
            'fecha_inicio' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['seccion_id' => 'sección', 'docente_id' => 'docente guía', 'fecha_inicio' => 'fecha de inicio'];
    }

    public function messages(): array
    {
        return ['docente_id.exists' => 'Elige un docente activo.'];
    }
}
