<?php

namespace App\Http\Requests\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\TipoIngreso;
use App\Models\Matricula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Corrige los datos de una matrícula. La sección se cambia aparte (respetando el cupo) y el
 * retiro/reactivación tienen sus propias acciones: aquí el estado solo va entre pendiente,
 * activa y finalizada.
 */
class ActualizarMatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Matricula $matricula */
        $matricula = $this->route('matricula');
        $retirada = $matricula->estado === EstadoMatricula::Retirada;

        return [
            'fecha_matricula' => ['required', 'date'],
            'tipo' => ['required', Rule::enum(TipoIngreso::class)],
            'colegio_procedencia' => ['nullable', 'required_if:tipo,traslado', 'string', 'max:150'],
            'estado' => $retirada
                ? ['prohibited']
                : ['required', Rule::in([EstadoMatricula::Pendiente->value, EstadoMatricula::Activa->value, EstadoMatricula::Finalizada->value])],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            /** @var Matricula $matricula */
            $matricula = $this->route('matricula');
            if ($v->errors()->has('fecha_matricula') || ! $matricula->fecha_retiro) {
                return;
            }
            if ($matricula->fecha_retiro->lt(Carbon::parse($this->input('fecha_matricula'))->startOfDay())) {
                $v->errors()->add('fecha_matricula', 'La fecha de matrícula no puede ser posterior al retiro ('.$matricula->fecha_retiro->format('d/m/Y').').');
            }
        }];
    }

    public function attributes(): array
    {
        return ['fecha_matricula' => 'fecha de matrícula', 'tipo' => 'tipo de ingreso', 'colegio_procedencia' => 'colegio de procedencia'];
    }

    public function messages(): array
    {
        return [
            'colegio_procedencia.required_if' => 'En un traslado indica de qué colegio viene.',
            'estado.prohibited' => 'La matrícula está retirada: usa «Reactivar» para cambiar su estado.',
        ];
    }
}
