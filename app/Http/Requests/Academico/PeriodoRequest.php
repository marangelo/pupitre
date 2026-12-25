<?php

namespace App\Http\Requests\Academico;

use App\Models\PeriodoLectivo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Alta y cambio de un año lectivo (tabla periodos_lectivos). */
class PeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol:administrador
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre' => trim((string) $this->input('nombre'))]);
    }

    public function rules(): array
    {
        $periodo = $this->route('periodo');

        return [
            'nombre' => ['required', 'string', 'max:50', Rule::unique('periodos_lectivos', 'nombre')->ignore($periodo?->id)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'nota_minima' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'año', 'fecha_inicio' => 'fecha de inicio', 'fecha_fin' => 'fecha de fin', 'nota_minima' => 'nota mínima'];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un año lectivo con ese nombre.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    /** Si el año ya tiene semestres, las fechas nuevas deben seguir conteniéndolos. */
    public function after(): array
    {
        return [function (Validator $v) {
            $periodo = $this->route('periodo');
            if (! $periodo instanceof PeriodoLectivo || $v->errors()->isNotEmpty()) {
                return;
            }
            $rango = $periodo->semestres()->selectRaw('min(fecha_inicio) as desde, max(fecha_fin) as hasta')->toBase()->first();
            if (! $rango?->desde) {
                return;
            }
            if (Carbon::parse($this->input('fecha_inicio'))->gt($rango->desde)) {
                $v->errors()->add('fecha_inicio', 'El semestre I empieza el '.fecha_corta($rango->desde).': el año no puede empezar después.');
            }
            if (Carbon::parse($this->input('fecha_fin'))->lt($rango->hasta)) {
                $v->errors()->add('fecha_fin', 'El semestre II termina el '.fecha_corta($rango->hasta).': el año no puede terminar antes.');
            }
        }];
    }
}
