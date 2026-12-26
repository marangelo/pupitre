<?php

namespace App\Http\Requests\Cobros;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Actividad del año: (periodo_id, nombre) único. */
class ActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    public function rules(): array
    {
        $actividad = $this->route('actividad');

        return [
            'periodo_id' => ['required', 'integer', 'exists:periodos_lectivos,id'],
            'nombre' => ['required', 'string', 'max:100',
                Rule::unique('actividades', 'nombre')->where('periodo_id', $this->integer('periodo_id'))->ignore($actividad)],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'fecha' => ['nullable', 'date'],
            'obligatoria' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_id.required' => 'Elige el año lectivo.',
            'periodo_id.exists' => 'El año lectivo no existe.',
            'nombre.required' => 'Escribe el nombre de la actividad.',
            'nombre.max' => 'El nombre admite hasta 100 caracteres.',
            'nombre.unique' => 'Ya hay una actividad con ese nombre en ese año.',
            'descripcion.max' => 'La descripción es demasiado larga.',
            'fecha.date' => 'Escribe una fecha válida.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return [
            'periodo_id' => $this->integer('periodo_id'),
            'nombre' => trim($this->string('nombre')),
            'descripcion' => $this->filled('descripcion') ? trim($this->string('descripcion')) : null,
            'fecha' => $this->input('fecha') ?: null,
            'obligatoria' => $this->boolean('obligatoria'),
        ];
    }
}
