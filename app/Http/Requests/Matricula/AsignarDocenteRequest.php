<?php

namespace App\Http\Requests\Matricula;

use App\Servicios\Matricula\AniosLectivos;
use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Docente para una materia de una sección. La materia debe estar en el plan del grado
 * (grado_materias); el cruce de fechas lo comprueba Relevo al guardar.
 */
class AsignarDocenteRequest extends FormRequest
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
            'materia_id' => ['required', 'integer', Rule::exists('materias', 'id')],
            'docente_id' => ['required', 'integer', Rule::exists('docentes', 'id')->where('activo', 1)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if (! $v->errors()->has('fecha_inicio') && ($periodo = \App\Models\Seccion::query()->with('periodo')->find($this->integer('seccion_id'))?->periodo) && ($msg = AniosLectivos::fueraDelAnio($periodo, $this->input('fecha_inicio')))) {
                $v->errors()->add('fecha_inicio', $msg);
            }
            if ($v->errors()->hasAny(['seccion_id', 'materia_id'])) {
                return;
            }
            $gradoId = Seccion::query()->whereKey($this->integer('seccion_id'))->value('grado_id');
            $enPlan = DB::table('grado_materias')->where('grado_id', $gradoId)->where('materia_id', $this->integer('materia_id'))->exists();
            if (! $enPlan) {
                $v->errors()->add('materia_id', 'Esa materia no está en el plan de estudio del grado. Agrégala en «Grados y plan».');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'seccion_id' => 'sección', 'materia_id' => 'materia', 'docente_id' => 'docente',
            'fecha_inicio' => 'fecha de inicio', 'fecha_fin' => 'fecha de fin',
        ];
    }

    public function messages(): array
    {
        return ['docente_id.exists' => 'Elige un docente activo.', 'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior al inicio.'];
    }
}
