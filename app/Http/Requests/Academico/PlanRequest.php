<?php

namespace App\Http\Requests\Academico;

use App\Models\Asignacion;
use App\Models\Grado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Plan de estudio de un grado (tabla grado_materias): qué materias lleva.
 * Una materia con docentes asignados hoy en una sección del grado no se puede quitar
 * (las asignaciones exigen que la materia esté en el plan del grado).
 */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'materias' => ['nullable', 'array'],
            'materias.*' => ['integer', 'distinct', 'exists:materias,id'],
        ];
    }

    public function messages(): array
    {
        return ['materias.*.exists' => 'Una de las materias ya no existe. Recarga la página.'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            /** @var Grado $grado */
            $grado = $this->route('grado');
            $quitadas = $grado->materias()->pluck('materias.id')->diff($this->materias());
            if ($quitadas->isEmpty()) {
                return;
            }

            $ocupadas = Asignacion::query()->vigentes()
                ->whereIn('asignaciones.materia_id', $quitadas)
                ->whereHas('seccion', fn (Builder $s) => $s->where('grado_id', $grado->id))
                ->join('materias', 'materias.id', '=', 'asignaciones.materia_id')
                ->distinct()
                ->pluck('materias.nombre');

            foreach ($ocupadas as $nombre) {
                $v->errors()->add('materias', "No se puede quitar {$nombre}: tiene docentes asignados en una sección de este grado.");
            }
        }];
    }

    /** @return list<int> */
    public function materias(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->input('materias', []))));
    }
}
