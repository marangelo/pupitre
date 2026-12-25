<?php

namespace App\Http\Requests\Notas;

use App\Enums\EstadoMatricula;
use App\Models\Evaluacion;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Una celda de la planilla: los puntos de un alumno en una evaluación.
 *
 * Reglas (docs/reglas-de-negocio.md): asignación vigente (403 si no); puntos ≥ 0 y no mayores que
 * el puntaje máximo; el alumno tiene matrícula activa en la sección evaluada; el corte está abierto.
 * Puntos vacíos = sin calificar (cuenta como 0 en la nota).
 */
class CalificarRequest extends FormRequest
{
    public function authorize(PermisosNotas $permisos): bool
    {
        $permisos->autorizarEvaluacion($this->user(), $this->evaluacion());

        return true;
    }

    protected function prepareForValidation(): void
    {
        $p = $this->input('puntos');
        if (is_string($p)) {
            $p = trim(str_replace(',', '.', $p));
            $this->merge(['puntos' => $p === '' ? null : $p]);
        }
    }

    public function rules(): array
    {
        $evaluacion = $this->evaluacion();

        return [
            'matricula_id' => ['required', 'integer', Rule::exists('matriculas', 'id')
                ->where('seccion_id', $evaluacion->seccion_id)
                ->where('estado', EstadoMatricula::Activa->value)],
            'puntos' => ['nullable', 'numeric', 'min:0', 'max:'.(float) $evaluacion->puntaje_maximo, 'decimal:0,2'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->evaluacion()->corte()->value('cerrado')) {
                $v->errors()->add('puntos', 'El corte está cerrado: ya no se pueden cambiar las notas.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['matricula_id' => 'alumno', 'puntos' => 'puntos'];
    }

    public function messages(): array
    {
        $max = cantidad($this->evaluacion()->puntaje_maximo);

        return [
            'matricula_id.exists' => 'El alumno no está matriculado (activo) en esta sección.',
            'puntos.numeric' => 'Escribe un número.',
            'puntos.min' => 'Los puntos no pueden ser negativos.',
            'puntos.max' => "Máximo {$max} puntos.",
            'puntos.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }

    public function evaluacion(): Evaluacion
    {
        return $this->route('evaluacion');
    }
}
