<?php

namespace App\Http\Requests\Personas;

use App\Enums\Sexo;
use App\Models\Alumno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos del alumno (alta y edición).
 *
 * Regla: antes de registrar, buscar para no duplicar. Además del documento y el código
 * (únicos en la base), al registrar se avisa si ya hay un alumno con los mismos nombres,
 * apellidos y fecha de nacimiento; para seguir hay que confirmarlo (confirmar_duplicado).
 */
class AlumnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = fn (?string $v) => $v === null ? null : (trim(preg_replace('/\s+/', ' ', $v)) ?: null);

        $this->merge([
            'codigo' => $limpio($this->input('codigo')) ? mb_strtoupper($limpio($this->input('codigo'))) : null,
            'documento' => $limpio($this->input('documento')) ? mb_strtoupper($limpio($this->input('documento'))) : null,
            'nombres' => $limpio($this->input('nombres')),
            'apellidos' => $limpio($this->input('apellidos')),
            'direccion' => $limpio($this->input('direccion')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('alumno')?->id;

        return [
            'codigo' => ['required', 'string', 'max:20', Rule::unique('alumnos', 'codigo')->ignore($id)],
            'documento' => ['nullable', 'string', 'max:30', Rule::unique('alumnos', 'documento')->ignore($id)],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'sexo' => ['required', Rule::enum(Sexo::class)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_foto' => ['sometimes', 'boolean'],
            'confirmar_duplicado' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'codigo' => 'código',
            'documento' => 'documento',
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'sexo' => 'sexo',
            'direccion' => 'dirección',
            'foto' => 'foto',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya hay un alumno con ese código.',
            'documento.unique' => 'Ya hay un alumno con ese documento. Búscalo antes de registrarlo otra vez.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'fecha_nacimiento.after' => 'Revisa la fecha de nacimiento.',
            'foto.image' => 'La foto debe ser una imagen.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'foto.max' => 'La foto no puede pasar de 2 MB.',
        ];
    }

    /** Posible duplicado (mismo nombre completo y fecha de nacimiento) solo al registrar. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->route('alumno') || $validator->errors()->isNotEmpty() || $this->boolean('confirmar_duplicado')) {
                    return;
                }

                $iguales = Alumno::query()
                    ->where('nombres', $this->input('nombres'))
                    ->where('apellidos', $this->input('apellidos'))
                    ->whereDate('fecha_nacimiento', $this->input('fecha_nacimiento'))
                    ->exists();

                if ($iguales) {
                    $validator->errors()->add('confirmar_duplicado', 'Ya hay un alumno con el mismo nombre y fecha de nacimiento. Revisa las coincidencias; si es otra persona, marca la casilla para registrarlo.');
                }
            },
        ];
    }

    /** @return array<string, mixed> Columnas de alumnos (sin la foto). */
    public function datos(): array
    {
        return $this->safe()->only(['codigo', 'documento', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo', 'direccion']);
    }
}
