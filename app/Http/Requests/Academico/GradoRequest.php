<?php

namespace App\Http\Requests\Academico;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y cambio de un grado (tabla grados). */
class GradoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre' => trim((string) $this->input('nombre'))]);
        if (blank($this->input('orden'))) {
            // Posición opcional en pantalla: la de siempre al editar, la última al crear.
            $this->merge(['orden' => $this->route('grado')?->orden ?? ((int) \App\Models\Grado::max('orden') + 1)]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('grado')?->id;

        return [
            'nombre' => ['required', 'string', 'max:50', Rule::unique('grados', 'nombre')->ignore($id)],
            'orden' => ['required', 'integer', 'min:1', 'max:9999999', Rule::unique('grados', 'orden')->ignore($id)],
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'orden' => 'orden'];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un grado con ese nombre.',
            'orden.unique' => 'Otro grado ya usa ese número de orden.',
        ];
    }
}
