<?php

namespace App\Http\Requests\Cobros;

use App\Enums\TipoConcepto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Concepto de cobro: nombre único, tipo del ENUM tipo_concepto. */
class ConceptoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige rol administrador
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('conceptos_cobro', 'nombre')->ignore($this->route('concepto'))],
            'tipo' => ['required', Rule::enum(TipoConcepto::class)],
            'activo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'tipo' => 'tipo'];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre del concepto.',
            'nombre.max' => 'El nombre admite hasta 100 caracteres.',
            'nombre.unique' => 'Ya hay un concepto con ese nombre.',
            'tipo.required' => 'Elige el tipo.',
            'tipo.enum' => 'Elige un tipo de la lista.',
        ];
    }

    /** @return array{nombre:string, tipo:TipoConcepto, activo:bool} */
    public function datos(): array
    {
        return [
            'nombre' => trim($this->string('nombre')),
            'tipo' => TipoConcepto::from($this->input('tipo')),
            'activo' => $this->boolean('activo', true),
        ];
    }
}
