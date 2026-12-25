<?php

namespace App\Http\Requests\Academico;

use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta y cambio de una sección (tabla secciones): grado + año + nombre únicos.
 * Con matrículas no se cambia de año ni de grado, ni se baja el cupo por debajo de los matriculados.
 */
class SeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre' => mb_strtoupper(trim((string) $this->input('nombre')))]);
    }

    public function rules(): array
    {
        return [
            'periodo_id' => ['required', 'integer', 'exists:periodos_lectivos,id'],
            'grado_id' => ['required', 'integer', 'exists:grados,id'],
            'nombre' => ['required', 'string', 'max:10', Rule::unique('secciones', 'nombre')
                ->where('grado_id', (int) $this->input('grado_id'))
                ->where('periodo_id', (int) $this->input('periodo_id'))
                ->ignore($this->route('seccion')?->id)],
            'cupo_maximo' => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['periodo_id' => 'año lectivo', 'grado_id' => 'grado', 'nombre' => 'nombre', 'cupo_maximo' => 'cupo máximo'];
    }

    public function messages(): array
    {
        return ['nombre.unique' => 'Ese grado ya tiene una sección con ese nombre en este año.'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $seccion = $this->route('seccion');
            if (! $seccion instanceof Seccion || $v->errors()->isNotEmpty()) {
                return;
            }
            $matriculados = $seccion->matriculadosQueOcupanCupo();
            $tieneMatriculas = $matriculados > 0 || $seccion->matriculas()->exists();

            if ($tieneMatriculas && (int) $this->input('periodo_id') !== $seccion->periodo_id) {
                $v->errors()->add('periodo_id', 'La sección ya tiene matrículas: no se puede pasar a otro año.');
            }
            if ($tieneMatriculas && (int) $this->input('grado_id') !== $seccion->grado_id) {
                $v->errors()->add('grado_id', 'La sección ya tiene matrículas: no se puede pasar a otro grado.');
            }
            if ((int) $this->input('cupo_maximo') < $matriculados) {
                $v->errors()->add('cupo_maximo', "Ya hay {$matriculados} alumnos matriculados: el cupo no puede ser menor.");
            }
        }];
    }
}
