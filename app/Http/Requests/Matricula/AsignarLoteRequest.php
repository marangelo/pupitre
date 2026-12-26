<?php

namespace App\Http\Requests\Matricula;

use App\Servicios\Matricula\AniosLectivos;
use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Asignar un profesor a una o varias materias de una sección (regla 2: sección + materia).
 * Llega materias[] (las marcadas) o solo (el botón de una fila) + docente_id; se arma docentes[materia_id] = docente_id.
 * Misma fecha de inicio para todas.
 * Las mismas validaciones que una sola: materia del plan del grado y docente activo;
 * el cruce de fechas lo revisa Relevo::asignar.
 */
class AsignarLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $materias = $this->filled('solo') ? [$this->input('solo')] : (array) $this->input('materias', []);
        $docente = $this->input('docente_id');
        $this->merge(['docentes' => filled($docente) ? array_fill_keys(array_filter($materias, 'filled'), $docente) : []]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'fecha_inicio' => ['required', 'date'],
            'docentes' => ['required', 'array'],
            'docentes.*' => ['integer', Rule::exists('docentes', 'id')->where('activo', 1)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if (! $v->errors()->has('fecha_inicio') && ($periodo = \App\Models\Seccion::query()->with('periodo')->find($this->integer('seccion_id'))?->periodo) && ($msg = AniosLectivos::fueraDelAnio($periodo, $this->input('fecha_inicio')))) {
                $v->errors()->add('fecha_inicio', $msg);
            }
            if ($v->errors()->hasAny(['seccion_id', 'docentes'])) {
                return;
            }
            $gradoId = Seccion::query()->whereKey($this->integer('seccion_id'))->value('grado_id');
            $materias = array_map('intval', array_keys($this->input('docentes')));
            $enPlan = DB::table('grado_materias')->where('grado_id', $gradoId)->whereIn('materia_id', $materias)->count();
            if ($enPlan !== count($materias)) {
                $v->errors()->add('docentes', 'Alguna materia no está en el plan de estudio del grado.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['seccion_id' => 'sección', 'fecha_inicio' => 'fecha de inicio', 'docentes' => 'docentes'];
    }

    public function messages(): array
    {
        return [
            'docentes.required' => 'Marca al menos una materia y elige el profesor.',
            'docentes.*.exists' => 'Elige docentes activos.',
        ];
    }
}
