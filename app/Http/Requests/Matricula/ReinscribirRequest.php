<?php

namespace App\Http\Requests\Matricula;

use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** "Pasar a continuidad": de una sección del año anterior a una del año nuevo. */
class ReinscribirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'seccion_origen_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'seccion_destino_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'fecha_matricula' => ['required', 'date'],
            'alumnos' => ['required', 'array', 'min:1'],
            'alumnos.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['seccion_origen_id', 'seccion_destino_id'])) {
                return;
            }
            $origen = Seccion::query()->with('periodo:id,fecha_inicio')->find($this->integer('seccion_origen_id'));
            $destino = Seccion::query()->with('periodo:id,fecha_inicio')->find($this->integer('seccion_destino_id'));

            if (! $destino->periodo->fecha_inicio->gt($origen->periodo->fecha_inicio)) {
                $v->errors()->add('seccion_destino_id', 'La sección de destino debe ser de un año posterior al de origen.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'seccion_origen_id' => 'sección de origen',
            'seccion_destino_id' => 'sección de destino',
            'fecha_matricula' => 'fecha de matrícula',
        ];
    }

    public function messages(): array
    {
        return ['alumnos.required' => 'Marca al menos un alumno.', 'alumnos.min' => 'Marca al menos un alumno.'];
    }
}
