<?php

namespace App\Http\Requests\Matricula;

use App\Servicios\Matricula\AniosLectivos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function after(): array
    {
        return [function (Validator $v) {
            if (! $v->errors()->has('fecha_inicio') && ($periodo = \App\Models\Seccion::query()->with('periodo')->find($this->integer('seccion_id'))?->periodo) && ($msg = AniosLectivos::fueraDelAnio($periodo, $this->input('fecha_inicio')))) {
                $v->errors()->add('fecha_inicio', $msg);
            }
        }];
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
