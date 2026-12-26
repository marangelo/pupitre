<?php

namespace App\Http\Requests\Cobros;

use App\Enums\Sexo;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Seccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Precio de un concepto de una actividad. Valida lo que la base no aplica:
 *  - monto ≥ 0 (chk_actividad_costo_monto);
 *  - grado y sección no a la vez (chk_actividad_costo_alcance): se elige un alcance;
 *  - no repetir un precio con el mismo alcance (el índice único deja pasar repetidos con NULL);
 *  - la sección es del año de la actividad.
 */
class ActividadCostoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['concepto_nuevo' => trim((string) $this->input('concepto_nuevo')) ?: null]);
        if (is_string($this->input('monto'))) {
            $this->merge(['monto' => str_replace([',', ' '], '', $this->input('monto'))]);
        }
    }

    public function rules(): array
    {
        return [
            // Sin conceptos de actividad todavía: se escribe el nombre y se crea al guardar.
            'concepto_id' => ['nullable', 'required_without:concepto_nuevo', 'integer', Rule::exists('conceptos_cobro', 'id')],
            'concepto_nuevo' => ['nullable', 'string', 'max:100', Rule::unique('conceptos_cobro', 'nombre')],
            'alcance' => ['required', Rule::in(['general', 'grado', 'seccion'])],
            'grado_id' => ['nullable', 'required_if:alcance,grado', 'integer', 'exists:grados,id'],
            'seccion_id' => ['nullable', 'required_if:alcance,seccion', 'integer', 'exists:secciones,id'],
            'sexo' => ['nullable', Rule::enum(Sexo::class)],
            'monto' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'concepto_id.required_without' => 'Elige el cobro o escribe su nombre.',
            'concepto_nuevo.unique' => 'Ya hay un cobro con ese nombre: elígelo de la lista.',
            'concepto_id.exists' => 'El concepto no existe.',
            'alcance.required' => 'Elige a quién se aplica el precio.',
            'alcance.in' => 'Elige un alcance de la lista.',
            'grado_id.required_if' => 'Elige el grado.',
            'grado_id.exists' => 'El grado no existe.',
            'seccion_id.required_if' => 'Elige la sección.',
            'seccion_id.exists' => 'La sección no existe.',
            'sexo.enum' => 'Elige un sexo de la lista.',
            'monto.required' => 'Escribe el monto.',
            'monto.numeric' => 'Escribe un monto válido.',
            'monto.min' => 'El monto no puede ser negativo.',
            'monto.max' => 'El monto es demasiado grande.',
            'monto.decimal' => 'Usa como máximo 2 decimales.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $datos = $this->datos();
            $actividad = $this->actividad();

            if ($datos['seccion_id'] && Seccion::whereKey($datos['seccion_id'])->value('periodo_id') !== $actividad->periodo_id) {
                $v->errors()->add('seccion_id', 'La sección debe ser del mismo año que la actividad.');

                return;
            }

            // Comparación que trata NULL = NULL (el índice único no lo hace).
            $repetido = ActividadCosto::query()
                ->where('actividad_id', $actividad->id)
                ->where('concepto_id', $datos['concepto_id'])
                ->whereRaw('grado_id <=> ?', [$datos['grado_id']])
                ->whereRaw('seccion_id <=> ?', [$datos['seccion_id']])
                ->whereRaw('sexo <=> ?', [$datos['sexo']])
                ->when($this->route('costo'), fn ($q, $costo) => $q->whereKeyNot($costo->id))
                ->exists();
            if ($repetido) {
                $v->errors()->add('alcance', 'Ya hay un precio de ese concepto con el mismo alcance y sexo.');
            }
        }];
    }

    /** @return array{concepto_id:int, grado_id:?int, seccion_id:?int, sexo:?string, monto:string} */
    public function datos(): array
    {
        $alcance = $this->input('alcance');

        return [
            'concepto_id' => $this->integer('concepto_id') ?: null,
            'grado_id' => $alcance === 'grado' ? $this->integer('grado_id') : null,
            'seccion_id' => $alcance === 'seccion' ? $this->integer('seccion_id') : null,
            'sexo' => $this->input('sexo') ?: null,
            'monto' => number_format((float) $this->input('monto'), 2, '.', ''),
        ];
    }

    private function actividad(): Actividad
    {
        return $this->route('actividad');
    }
}
