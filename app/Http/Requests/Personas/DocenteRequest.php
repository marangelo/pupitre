<?php

namespace App\Http\Requests\Personas;

use App\Enums\Sexo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos del docente. fecha_salida no se edita aquí (ver "Registrar salida"), pero la
 * fecha de ingreso no puede quedar después de una salida ya registrada (chk_docente_fechas).
 */
class DocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = fn (?string $v) => $v === null ? null : (trim(preg_replace('/\s+/', ' ', $v)) ?: null);

        $datos = [];
        foreach (['nombres', 'apellidos', 'direccion', 'telefono', 'especialidad', 'contacto_emergencia', 'telefono_emergencia'] as $campo) {
            $datos[$campo] = $limpio($this->input($campo));
        }
        $datos['documento'] = $limpio($this->input('documento')) ? mb_strtoupper($limpio($this->input('documento'))) : null;
        $datos['correo'] = $limpio($this->input('correo')) ? mb_strtolower($limpio($this->input('correo'))) : null;

        $this->merge($datos);
    }

    public function rules(): array
    {
        $id = $this->route('docente')?->id;

        return [
            'documento' => ['required', 'string', 'max:30', Rule::unique('docentes', 'documento')->ignore($id)],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'sexo' => ['nullable', Rule::enum(Sexo::class)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'email', 'max:150', Rule::unique('docentes', 'correo')->ignore($id)],
            'especialidad' => ['nullable', 'string', 'max:100'],
            'fecha_ingreso' => ['nullable', 'date'],
            'contacto_emergencia' => ['nullable', 'string', 'max:150'],
            'telefono_emergencia' => ['nullable', 'string', 'max:20'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_foto' => ['sometimes', 'boolean'],
        ];
    }

    /** Columnas del docente (sin la foto, que el controlador guarda aparte). */
    public function datos(): array
    {
        return $this->safe()->except(['foto', 'quitar_foto']);
    }

    public function attributes(): array
    {
        return [
            'fecha_nacimiento' => 'fecha de nacimiento',
            'direccion' => 'dirección',
            'telefono' => 'teléfono',
            'fecha_ingreso' => 'fecha de ingreso',
            'contacto_emergencia' => 'contacto de emergencia',
            'telefono_emergencia' => 'teléfono de emergencia',
        ];
    }

    public function messages(): array
    {
        return [
            'documento.unique' => 'Ya hay un docente con ese documento.',
            'correo.unique' => 'Ya hay un docente con ese correo.',
            'correo.email' => 'Escribe un correo válido.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $salida = $this->route('docente')?->fecha_salida;
                $ingreso = $this->input('fecha_ingreso');
                if ($salida && $ingreso && ! $validator->errors()->has('fecha_ingreso') && $salida->lt(Carbon::parse($ingreso)->startOfDay())) {
                    $validator->errors()->add('fecha_ingreso', 'La fecha de ingreso no puede ser posterior a la salida ('.$salida->format('d/m/Y').').');
                }
            },
        ];
    }
}
