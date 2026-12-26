<?php

namespace App\Http\Requests\Personas;

use App\Models\Alumno;
use App\Models\Encargado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Vínculo alumno ↔ encargado (alumno_encargados). Al crear, llegan alumno_id y encargado_id. */
class VinculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $p = trim((string) $this->input('parentesco'));
        $this->merge(['parentesco' => $p === '' ? null : mb_strtolower(preg_replace('/\s+/', ' ', $p))]);
    }

    public function rules(): array
    {
        $crear = $this->isMethod('post');

        return [
            'alumno_id' => [Rule::requiredIf($crear), 'integer', Rule::exists(Alumno::class, 'id')],
            'encargado_id' => [Rule::requiredIf($crear), 'integer', Rule::exists(Encargado::class, 'id')],
            'parentesco' => ['required', 'string', 'max:30'],
            'es_principal' => ['sometimes', 'boolean'],
            'acceso_en_linea' => ['sometimes', 'boolean'],
            'volver' => ['nullable', Rule::in(['alumno', 'encargado'])],
        ];
    }

    public function attributes(): array
    {
        return ['parentesco' => 'parentesco', 'encargado_id' => 'encargado', 'alumno_id' => 'alumno'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->isMethod('post') || $validator->errors()->isNotEmpty()) {
                    return;
                }
                $existe = DB::table('alumno_encargados')
                    ->where('alumno_id', $this->integer('alumno_id'))
                    ->where('encargado_id', $this->integer('encargado_id'))
                    ->exists();
                if ($existe) {
                    $validator->errors()->add('encargado_id', 'Ese encargado ya está vinculado a este alumno.');
                }
            },
        ];
    }
}
