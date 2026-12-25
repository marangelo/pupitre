<?php

namespace App\Http\Requests\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Models\Alumno;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Servicios\Matricula\Cupos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Matrícula nueva (docs/reglas-de-negocio.md → Matrícula):
 * una por alumno y año, en una sección del año, sin superar el cupo; el traslado exige colegio.
 * El cupo se vuelve a comprobar con la sección bloqueada al guardar (Cupos::asegurar).
 */
class GuardarMatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'alumno_id' => ['required', 'integer', Rule::exists('alumnos', 'id')],
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'fecha_matricula' => ['required', 'date'],
            'tipo' => ['required', Rule::enum(TipoIngreso::class)],
            'colegio_procedencia' => ['nullable', 'required_if:tipo,traslado', 'string', 'max:150'],
            'estado' => ['required', Rule::in([EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value])],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['alumno_id', 'seccion_id'])) {
                return;
            }

            $alumno = Alumno::query()->select('id', 'nombres', 'apellidos', 'activo')->find($this->integer('alumno_id'));
            $seccion = Seccion::query()->with('grado:id,nombre', 'periodo:id,nombre')->find($this->integer('seccion_id'));

            if (! $alumno->activo) {
                $v->errors()->add('alumno_id', "{$alumno->nombres} {$alumno->apellidos} está inactivo. Actívalo en su expediente antes de matricularlo.");

                return;
            }

            $existe = Matricula::query()->where('alumno_id', $alumno->id)->where('periodo_id', $seccion->periodo_id)->exists();
            if ($existe) {
                $v->errors()->add('seccion_id', "{$alumno->nombres} ya tiene matrícula en {$seccion->periodo->nombre}. Un alumno tiene una sola matrícula por año: edita la existente o cambia su sección.");

                return;
            }

            $cupos = app(Cupos::class);
            if ($cupos->ocupados($seccion->id) >= $seccion->cupo_maximo) {
                $v->errors()->add('seccion_id', 'La sección '.Cupos::nombre($seccion)." ya está llena (cupo de {$seccion->cupo_maximo}).");
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'alumno_id' => 'alumno',
            'seccion_id' => 'sección',
            'fecha_matricula' => 'fecha de matrícula',
            'tipo' => 'tipo de ingreso',
            'colegio_procedencia' => 'colegio de procedencia',
        ];
    }

    public function messages(): array
    {
        return [
            'colegio_procedencia.required_if' => 'En un traslado indica de qué colegio viene.',
            'seccion_id.required' => 'Elige la sección.',
        ];
    }
}
