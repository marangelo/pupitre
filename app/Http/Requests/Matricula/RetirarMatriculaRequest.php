<?php

namespace App\Http\Requests\Matricula;

use App\Enums\EstadoMatricula;
use App\Models\Matricula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Retiro durante el año: fecha (no anterior a la matrícula) y motivo. */
class RetirarMatriculaRequest extends FormRequest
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

        return [
            'fecha_retiro' => ['required', 'date', 'after_or_equal:'.$matricula->fecha_matricula->toDateString()],
            'motivo_retiro' => ['required', 'string', 'max:150'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            /** @var Matricula $matricula */
            $matricula = $this->route('matricula');
            if (! in_array($matricula->estado, [EstadoMatricula::Pendiente, EstadoMatricula::Activa], true)) {
                $v->errors()->add('fecha_retiro', 'Solo se retira una matrícula pendiente o activa (esta está '.mb_strtolower($matricula->estado->etiqueta()).').');
            }
        }];
    }

    public function attributes(): array
    {
        return ['fecha_retiro' => 'fecha de retiro', 'motivo_retiro' => 'motivo'];
    }

    public function messages(): array
    {
        /** @var Matricula $matricula */
        $matricula = $this->route('matricula');

        return ['fecha_retiro.after_or_equal' => 'El retiro no puede ser antes de la matrícula ('.$matricula->fecha_matricula->format('d/m/Y').').'];
    }
}
