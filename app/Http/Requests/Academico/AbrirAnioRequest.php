<?php

namespace App\Http\Requests\Academico;

use App\Models\PeriodoLectivo;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Abrir un año a partir del anterior. Solo se piden el nombre, las fechas de los 4 cortes (de ellas
 * salen los semestres y el inicio y fin del año) y el guía de cada sección; lo demás se copia.
 * Las fechas se validan igual que el calendario de un año (CalendarioRequest).
 */
class AbrirAnioRequest extends CalendarioRequest
{
    protected function prepareForValidation(): void
    {
        $c = $this->input('cortes', []);
        $this->merge([
            'nombre' => trim((string) $this->input('nombre')),
            'semestres' => [
                1 => ['fecha_inicio' => $c[1]['fecha_inicio'] ?? null, 'fecha_fin' => $c[2]['fecha_fin'] ?? null],
                2 => ['fecha_inicio' => $c[3]['fecha_inicio'] ?? null, 'fecha_fin' => $c[4]['fecha_fin'] ?? null],
            ],
        ]);
    }

    public function rules(): array
    {
        return parent::rules() + [
            'origen_id' => ['required', 'integer', Rule::exists('periodos_lectivos', 'id')],
            'nombre' => ['required', 'string', 'max:50', Rule::unique('periodos_lectivos', 'nombre')],
            'guias' => ['array'],
            'guias.*' => ['nullable', 'integer', Rule::exists('docentes', 'id')->where('activo', 1)],
            'actividades' => ['array'],
            'actividades.*' => ['integer'],
            'materias' => ['array'],
            'materias.*' => ['integer'],
            'copiar_precios' => ['boolean'],
            'reinscribir' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'nombre.required' => 'Escribe el nombre del año.',
            'nombre.unique' => 'Ya existe un año con ese nombre.',
            'guias.*.exists' => 'Elige un docente activo.',
        ];
    }

    public function after(): array
    {
        return array_merge(parent::after(), [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $origen = PeriodoLectivo::find($this->integer('origen_id'));
            if ($origen && Carbon::parse($this->input('cortes.1.fecha_inicio'))->lte($origen->fecha_inicio)) {
                $v->errors()->add('cortes.1.fecha_inicio', "El año nuevo debe empezar después del {$origen->fecha_inicio->format('d/m/Y')}, cuando empezó {$origen->nombre}.");
            }
        }]);
    }

    /** El año nuevo va del inicio del corte 1 al fin del corte 4. */
    protected function limitesDelAnio(): array
    {
        return [Carbon::parse($this->input('cortes.1.fecha_inicio'))->startOfDay(), Carbon::parse($this->input('cortes.4.fecha_fin'))->startOfDay()];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return [
            'nombre' => $this->input('nombre'),
            'cortes' => $this->cortes(),
            'guias' => array_map(fn ($id) => $id ? (int) $id : null, (array) $this->input('guias', [])),
            'actividades' => array_map('intval', (array) $this->input('actividades', [])),
            'materias' => array_map('intval', (array) $this->input('materias', [])),
            'copiar_precios' => $this->boolean('copiar_precios'),
            'reinscribir' => $this->boolean('reinscribir'),
        ];
    }
}
