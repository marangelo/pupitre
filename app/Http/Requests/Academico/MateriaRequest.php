<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y cambio de una materia (tabla materias). */
class MateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => mb_strtoupper(trim((string) $this->input('codigo'))),
            'nombre' => trim((string) $this->input('nombre')),
        ]);
        if (blank($this->input('orden_boletin'))) {
            // Posición opcional en pantalla: la de siempre al editar, la última al crear.
            $this->merge(['orden_boletin' => $this->route('materia')?->orden_boletin ?? ((int) \App\Models\Materia::max('orden_boletin') + 1)]);
        }
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('materias', 'codigo')->ignore($this->route('materia')?->id)],
            'nombre' => ['required', 'string', 'max:100'],
            'escala_id' => ['required', 'integer', 'exists:escalas,id'],
            'orden_boletin' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return ['codigo' => 'código', 'escala_id' => 'escala', 'orden_boletin' => 'posición en el boletín'];
    }

    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya existe una materia con ese código.',
            'escala_id.required' => 'Elige la escala con la que se obtiene su nota cualitativa.',
        ];
    }
}
