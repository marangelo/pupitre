<?php

namespace App\Http\Requests\Academico;

use App\Servicios\Academico\RangosEscala;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Escala cualitativa con sus niveles (tablas escalas y escala_niveles).
 * La base no lo valida: 0 <= mínimo <= máximo <= 100, sin cruces ni huecos (RangosEscala).
 */
class EscalaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $niveles = array_values(array_filter((array) $this->input('niveles', []), fn ($n) => is_array($n)
            && implode('', array_map(fn ($x) => trim((string) $x), array_intersect_key($n, array_flip(['codigo', 'nombre', 'minimo', 'maximo'])))) !== ''));

        $this->merge([
            'nombre' => trim((string) $this->input('nombre')),
            'niveles' => array_map(fn ($n) => [
                'codigo' => mb_strtoupper(trim((string) ($n['codigo'] ?? ''))),
                'nombre' => trim((string) ($n['nombre'] ?? '')),
                'minimo' => $n['minimo'] ?? null,
                'maximo' => $n['maximo'] ?? null,
            ], $niveles),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('escalas', 'nombre')->ignore($this->route('escala')?->id)],
            'niveles' => ['required', 'array', 'min:1', 'max:20'],
            'niveles.*.codigo' => ['required', 'string', 'max:5', 'distinct'],
            'niveles.*.nombre' => ['required', 'string', 'max:50'],
            'niveles.*.minimo' => ['required', 'integer', 'min:0', 'max:100'],
            'niveles.*.maximo' => ['required', 'integer', 'min:0', 'max:100', 'gte:niveles.*.minimo'],
        ];
    }

    public function attributes(): array
    {
        return [
            'niveles.*.codigo' => 'código',
            'niveles.*.nombre' => 'nombre del nivel',
            'niveles.*.minimo' => 'mínimo',
            'niveles.*.maximo' => 'máximo',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe una escala con ese nombre.',
            'niveles.required' => 'Agrega al menos un nivel.',
            'niveles.*.codigo.distinct' => 'Hay dos niveles con el mismo código.',
            'niveles.*.maximo.gte' => 'El máximo no puede ser menor que el mínimo.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            foreach (app(RangosEscala::class)->problemas($this->input('niveles')) as $problema) {
                $v->errors()->add('niveles', $problema);
            }
        }];
    }

    /** @return list<array{codigo:string, nombre:string, minimo:int, maximo:int}> */
    public function niveles(): array
    {
        return array_map(fn ($n) => [
            'codigo' => $n['codigo'],
            'nombre' => $n['nombre'],
            'minimo' => (int) $n['minimo'],
            'maximo' => (int) $n['maximo'],
        ], array_values($this->validated('niveles')));
    }
}
