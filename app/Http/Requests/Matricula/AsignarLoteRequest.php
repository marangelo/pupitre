<?php

namespace App\Http\Requests\Matricula;

use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Asignar de una vez varias materias de una sección (regla 2: sección + materia).
 * docentes[materia_id] = docente_id; las vacías se omiten. Misma fecha de inicio para todas.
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
        $this->merge(['docentes' => array_filter((array) $this->input('docentes', []), fn ($v) => filled($v))]);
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
            'docentes.required' => 'Elige el docente de al menos una materia.',
            'docentes.*.exists' => 'Elige docentes activos.',
        ];
    }
}
