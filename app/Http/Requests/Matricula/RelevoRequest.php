<?php

namespace App\Http\Requests\Matricula;

use App\Servicios\Matricula\AniosLectivos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function after(): array
    {
        return [function (Validator $v) {
            if (! $v->errors()->has('fecha') && ($periodo = ($this->route('asignacion') ?? $this->route('guia'))?->seccion()->with('periodo')->first()?->periodo) && ($msg = AniosLectivos::fueraDelAnio($periodo, $this->input('fecha')))) {
                $v->errors()->add('fecha', $msg);
            }
        }];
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
