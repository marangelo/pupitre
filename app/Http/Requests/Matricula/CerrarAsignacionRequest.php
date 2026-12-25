<?php

namespace App\Http\Requests\Matricula;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cierre (fecha_fin = último día del docente + motivo) de una asignación, de una guía o de todas
 * las de un docente que deja el colegio (entonces llega también docente_id).
 */
class CerrarAsignacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'docente_id' => [$this->routeIs('asignaciones.salida.store') ? 'required' : 'exclude', 'integer', Rule::exists('docentes', 'id')],
            'fecha_fin' => ['required', 'date'],
            'motivo_fin' => ['required', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['docente_id' => 'docente', 'fecha_fin' => 'último día', 'motivo_fin' => 'motivo'];
    }
}
