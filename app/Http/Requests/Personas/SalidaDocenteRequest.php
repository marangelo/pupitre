<?php

namespace App\Http\Requests\Personas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/** Registrar que el docente deja el colegio: fecha_salida >= fecha_ingreso (chk_docente_fechas). */
class SalidaDocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['fecha_salida' => ['required', 'date']];
    }

    public function attributes(): array
    {
        return ['fecha_salida' => 'fecha de salida'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $ingreso = $this->route('docente')?->fecha_ingreso;
                if ($ingreso && ! $validator->errors()->has('fecha_salida') && Carbon::parse($this->input('fecha_salida'))->lt($ingreso)) {
                    $validator->errors()->add('fecha_salida', 'La salida no puede ser antes del ingreso ('.$ingreso->format('d/m/Y').').');
                }
            },
        ];
    }
}
