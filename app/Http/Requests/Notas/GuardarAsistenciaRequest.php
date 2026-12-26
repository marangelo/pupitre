<?php

namespace App\Http\Requests\Notas;

use App\Enums\EstadoMatricula;
use App\Models\Corte;
use App\Models\Seccion;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

/**
 * Asistencia de una sección en un corte: por alumno, % de asistencia (0–100), % de puntualidad (0–100)
 * e inasistencias (≥ 0). La ingresa el docente guía vigente (supuesto en docs/pendientes.md).
 * Una fila con los tres campos vacíos se deja sin registro.
 *
 * filas[<matricula_id>][asistencia|puntualidad|inasistencias]
 */
class GuardarAsistenciaRequest extends FormRequest
{
    public function authorize(PermisosNotas $permisos): bool
    {
        $permisos->autorizarAsistencia($this->user(), $this->seccion()->id);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $filas = [];
        foreach ((array) $this->input('filas', []) as $id => $f) {
            $limpio = [];
            foreach (['asistencia', 'puntualidad', 'inasistencias'] as $k) {
                $v = is_array($f) ? ($f[$k] ?? null) : null;
                $v = is_string($v) ? trim(str_replace(',', '.', $v)) : $v;
                $limpio[$k] = $v === '' ? null : $v;
            }
            $filas[$id] = $limpio;
        }
        $this->merge(['filas' => $filas]);
    }

    public function rules(): array
    {
        return [
            'filas' => ['array'],
            'filas.*.asistencia' => ['nullable', 'required_with:filas.*.puntualidad,filas.*.inasistencias', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'filas.*.puntualidad' => ['nullable', 'required_with:filas.*.asistencia,filas.*.inasistencias', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'filas.*.inasistencias' => ['nullable', 'required_with:filas.*.asistencia,filas.*.puntualidad', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $corte = $this->corte();
            $periodo = DB::table('semestres')->where('id', $corte->semestre_id)->value('periodo_id');
            if ((int) $periodo !== (int) $this->seccion()->periodo_id) {
                $v->errors()->add('filas', 'El corte no es del año de la sección.');

                return;
            }
            if ($corte->cerrado && config('notas.corte_cerrado_bloquea_asistencia', true)) {
                $v->errors()->add('filas', "El corte {$corte->numero} está cerrado: ya no se puede cambiar la asistencia.");

                return;
            }

            // Solo alumnos con matrícula activa en la sección.
            $ids = array_map('intval', array_keys((array) $this->input('filas', [])));
            $validos = DB::table('matriculas')->where('seccion_id', $this->seccion()->id)
                ->where('estado', EstadoMatricula::Activa->value)->whereIn('id', $ids)->pluck('id')->map(fn ($i) => (int) $i)->all();
            if (array_diff($ids, $validos)) {
                $v->errors()->add('filas', 'Hay alumnos que no están matriculados (activos) en esta sección.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'filas.*.asistencia' => '% de asistencia',
            'filas.*.puntualidad' => '% de puntualidad',
            'filas.*.inasistencias' => 'inasistencias',
        ];
    }

    public function messages(): array
    {
        return [
            'required_with' => 'Completa los tres datos del alumno o deja los tres vacíos.',
            'max' => 'El :attribute no puede pasar de :max.',
            'filas.*.inasistencias.max' => 'Revisa las inasistencias.',
            'min' => 'No puede ser negativo.',
            'numeric' => 'Escribe un número.',
            'integer' => 'Escribe un número entero.',
        ];
    }

    public function seccion(): Seccion
    {
        return $this->route('seccion');
    }

    public function corte(): Corte
    {
        return $this->route('corte');
    }
}
