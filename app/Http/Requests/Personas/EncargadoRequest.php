<?php

namespace App\Http\Requests\Personas;

use App\Models\Alumno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos del encargado (padre, madre o tutor). Si llega alumno_id (alta desde el
 * expediente de un alumno), también los datos del vínculo.
 */
class EncargadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = fn (?string $v) => $v === null ? null : (trim(preg_replace('/\s+/', ' ', $v)) ?: null);

        $this->merge([
            'documento' => $limpio($this->input('documento')) ? mb_strtoupper($limpio($this->input('documento'))) : null,
            'nombres' => $limpio($this->input('nombres')),
            'apellidos' => $limpio($this->input('apellidos')),
            'telefono' => $limpio($this->input('telefono')),
            'correo' => $limpio($this->input('correo')) ? mb_strtolower($limpio($this->input('correo'))) : null,
            'parentesco' => $limpio($this->input('parentesco')) ? mb_strtolower($limpio($this->input('parentesco'))) : null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('encargado')?->id;
        $conAlumno = ! $id && $this->filled('alumno_id');

        return [
            'documento' => ['nullable', 'string', 'max:30', Rule::unique('encargados', 'documento')->ignore($id)],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'telefono' => ['required', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'email', 'max:150'],
            'alumno_id' => ['nullable', 'integer', Rule::exists(Alumno::class, 'id')],
            'parentesco' => [Rule::requiredIf($conAlumno), 'nullable', 'string', 'max:30'],
            'es_principal' => ['sometimes', 'boolean'],
            'acceso_en_linea' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['telefono' => 'teléfono', 'correo' => 'correo', 'parentesco' => 'parentesco'];
    }

    public function messages(): array
    {
        return [
            'documento.unique' => 'Ya hay un encargado con ese documento.',
            'correo.email' => 'Escribe un correo válido.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return $this->safe()->only(['documento', 'nombres', 'apellidos', 'telefono', 'correo']);
    }
}
