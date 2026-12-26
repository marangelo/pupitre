<?php

namespace App\Http\Requests\Notas;

use App\Models\Asignacion;
use App\Models\ComponenteNota;
use App\Models\Corte;
use App\Models\Evaluacion;
use App\Servicios\Notas\PermisosNotas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear o editar una evaluación (tarea, asignación o examen).
 *
 * Reglas (docs/reglas-de-negocio.md):
 *  - el docente tiene la asignación vigente de esa sección y materia (403 si no);
 *  - sección, corte y componente del mismo año;
 *  - puntaje_maximo > 0 (y cabe en decimal(5,2));
 *  - nombre único dentro de la sección, materia y corte;
 *  - el corte está abierto (al editar, también el corte actual de la evaluación);
 *  - al editar, el puntaje máximo no puede quedar por debajo de una nota ya puesta.
 */
class GuardarEvaluacionRequest extends FormRequest
{
    private ?int $seccionId = null;

    private ?int $materiaId = null;

    private ?int $periodoId = null;

    public function authorize(PermisosNotas $permisos): bool
    {
        $evaluacion = $this->evaluacion();
        if ($evaluacion) {
            $permisos->autorizarEvaluacion($this->user(), $evaluacion);
            $this->seccionId = $evaluacion->seccion_id;
            $this->materiaId = $evaluacion->materia_id;
        } else {
            /** @var Asignacion $asignacion */
            $asignacion = $this->route('asignacion');
            $permisos->autorizarAsignacion($this->user(), $asignacion);
            $this->seccionId = $asignacion->seccion_id;
            $this->materiaId = $asignacion->materia_id;
        }
        $this->periodoId = (int) DB::table('secciones')->where('id', $this->seccionId)->value('periodo_id');

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => trim((string) $this->input('nombre')),
            'puntaje_maximo' => is_string($p = $this->input('puntaje_maximo')) ? str_replace(',', '.', trim($p)) : $p,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100',
                Rule::unique('evaluaciones', 'nombre')
                    ->where('seccion_id', $this->seccionId)
                    ->where('materia_id', $this->materiaId)
                    ->where('corte_id', (int) $this->input('corte_id'))
                    ->ignore($this->evaluacion()?->id)],
            'corte_id' => ['required', 'integer',
                Rule::exists('cortes', 'id')->whereIn('semestre_id', DB::table('semestres')->where('periodo_id', $this->periodoId)->pluck('id')->all())],
            'componente_id' => ['required', 'integer', Rule::exists('componentes_nota', 'id')->where('periodo_id', $this->periodoId)],
            'puntaje_maximo' => ['required', 'numeric', 'gt:0', 'max:999.99', 'decimal:0,2'],
            'fecha' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->has('corte_id')) {
                return;
            }
            $corte = Corte::find((int) $this->input('corte_id'));
            if ($corte?->cerrado) {
                $v->errors()->add('corte_id', "El corte {$corte->numero} está cerrado: ya no se pueden cambiar sus notas.");
            }

            $evaluacion = $this->evaluacion();
            $this->validarTope($v, $evaluacion);
            if (! $evaluacion) {
                return;
            }
            if ((int) $evaluacion->corte_id !== (int) $corte?->id && Corte::whereKey($evaluacion->corte_id)->value('cerrado')) {
                $v->errors()->add('corte_id', 'La evaluación es de un corte cerrado: ya no se puede cambiar.');
            }
            if (! $v->errors()->has('puntaje_maximo')) {
                $mayor = (float) $evaluacion->calificaciones()->max('puntos');
                if ($mayor > (float) $this->input('puntaje_maximo')) {
                    $v->errors()->add('puntaje_maximo', 'Ya hay notas de hasta '.cantidad($mayor).' puntos: el puntaje máximo no puede ser menor.');
                }
            }
        }];
    }

    /**
     * Cada componente vale su porcentaje en puntos (acumulativo 70, examen 30): sus evaluaciones
     * del corte no pueden sumar más que eso.
     */
    private function validarTope(Validator $v, ?Evaluacion $evaluacion): void
    {
        if ($v->errors()->hasAny(['componente_id', 'puntaje_maximo'])) {
            return;
        }
        $componente = ComponenteNota::find((int) $this->input('componente_id'));
        if (! $componente) {
            return;
        }
        $usados = (float) Evaluacion::query()
            ->where('seccion_id', $this->seccionId)
            ->where('materia_id', $this->materiaId)
            ->where('corte_id', (int) $this->input('corte_id'))
            ->where('componente_id', $componente->id)
            ->when($evaluacion, fn ($q) => $q->whereKeyNot($evaluacion->id))
            ->sum('puntaje_maximo');
        $tope = (float) $componente->porcentaje;
        $quedan = max(0, $tope - $usados);
        if ((float) $this->input('puntaje_maximo') > $quedan + 0.0001) {
            $v->errors()->add('puntaje_maximo', $quedan > 0
                ? "{$componente->nombre} vale ".cantidad($tope).' pts y ya tiene '.cantidad($usados).': esta evaluación puede valer como máximo '.cantidad($quedan).'.'
                : "{$componente->nombre} ya tiene sus ".cantidad($tope).' pts completos. Baja lo que vale otra evaluación o bórrala.');
        }
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'corte_id' => 'corte',
            'componente_id' => 'componente',
            'puntaje_maximo' => 'puntaje máximo',
            'fecha' => 'fecha',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya hay una evaluación con ese nombre en este corte.',
            'corte_id.exists' => 'El corte no es del año de la sección.',
            'componente_id.exists' => 'El componente no es del año de la sección.',
            'puntaje_maximo.gt' => 'El puntaje máximo debe ser mayor que 0.',
            'puntaje_maximo.max' => 'El puntaje máximo no puede pasar de 999.99.',
            'puntaje_maximo.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }

    /** @return array{nombre:string, corte_id:int, componente_id:int, puntaje_maximo:string, fecha:?string} */
    public function datos(): array
    {
        $d = $this->validated();

        return [
            'nombre' => $d['nombre'],
            'corte_id' => (int) $d['corte_id'],
            'componente_id' => (int) $d['componente_id'],
            'puntaje_maximo' => (string) $d['puntaje_maximo'],
            'fecha' => $d['fecha'] ?? null,
        ];
    }

    private function evaluacion(): ?Evaluacion
    {
        $e = $this->route('evaluacion');

        return $e instanceof Evaluacion ? $e : null;
    }
}
