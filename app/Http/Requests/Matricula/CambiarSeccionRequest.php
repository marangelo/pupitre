<?php

namespace App\Http\Requests\Matricula;

use App\Enums\EstadoMatricula;
use App\Models\Matricula;
use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cambio de sección dentro del mismo año (misma matrícula). El cupo se comprueba al guardar,
 * con la sección bloqueada.
 */
class CambiarSeccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')]];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->has('seccion_id')) {
                return;
            }
            /** @var Matricula $matricula */
            $matricula = $this->route('matricula');
            $seccion = Seccion::query()->select('id', 'periodo_id')->find($this->integer('seccion_id'));

            if ($matricula->estado === EstadoMatricula::Retirada) {
                $v->errors()->add('seccion_id', 'La matrícula está retirada: reactívala antes de cambiar la sección.');
            } elseif ((int) $seccion->id === (int) $matricula->seccion_id) {
                $v->errors()->add('seccion_id', 'El alumno ya está en esa sección.');
            } elseif ((int) $seccion->periodo_id !== (int) $matricula->periodo_id) {
                $v->errors()->add('seccion_id', 'La sección nueva debe ser del mismo año lectivo.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['seccion_id' => 'sección'];
    }
}
