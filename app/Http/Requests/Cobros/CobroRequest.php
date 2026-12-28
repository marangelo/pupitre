<?php

namespace App\Http\Requests\Cobros;

use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ConceptoCobro;
use App\Servicios\Cobros\CatalogoCobros;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Nuevo cobro / editar cobro, desde "Cobros del año". Al editar, el tipo no cambia: sale del cobro.
 * Al editar una actividad con precios por sección o por sexo, no se tocan los precios (avanzado).
 */
class CobroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta exige administrador
    }

    protected function prepareForValidation(): void
    {
        $limpiar = fn ($v) => is_string($v) ? str_replace([',', ' ', 'C$'], '', $v) : $v;
        $montos = $this->input('montos', []);

        $tipo = $this->input('tipo');
        if ($c = $this->route('concepto')) {
            $tipo = $c->tipo->value;
        } elseif ($a = $this->route('actividad')) {
            $tipo = $a->costos()->with('concepto:id,tipo')->first()?->concepto?->tipo?->value ?? TipoConcepto::Actividad->value;
        }

        $this->merge([
            'tipo' => $tipo,
            'nombre' => trim((string) $this->input('nombre')),
            'monto' => $limpiar($this->input('monto')),
            'montos' => is_array($montos) ? array_map($limpiar, $montos) : [],
            'modo' => $this->input('modo', 'todos'),
        ]);
    }

    public function rules(): array
    {
        $tipo = TipoConcepto::tryFrom((string) $this->input('tipo'));
        $fijo = $tipo && CatalogoCobros::esFijo($tipo);

        return [
            'periodo_id' => ['required', 'integer', 'exists:periodos_lectivos,id'],
            'tipo' => ['required', Rule::enum(TipoConcepto::class)],
            'nombre' => array_filter([
                'required', 'string', 'max:100',
                $fijo ? Rule::unique('conceptos_cobro', 'nombre')->ignore($this->route('concepto')) : null,
                $tipo && ! $fijo ? Rule::unique('actividades', 'nombre')->where('periodo_id', $this->integer('periodo_id'))->ignore($this->route('actividad')) : null,
            ]),
            'fecha' => ['nullable', 'date'],
            'obligatoria' => ['boolean'],
            'modo' => ['required', Rule::in(['todos', 'grado'])],
            'monto' => [$this->precioAvanzado() ? 'nullable' : 'required_if:modo,todos', 'nullable', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'montos' => ['array'],
            'montos.*' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty() || $this->precioAvanzado()) {
                return;
            }
            if ($this->input('modo') === 'grado' && ! array_filter($this->input('montos', []), fn ($m) => $m !== null && $m !== '')) {
                $v->errors()->add('montos', 'Escribe el precio de al menos un grado.');
            }
            // Una actividad nueva no puede llamarse como un cobro fijo (comparten el catálogo de conceptos).
            $tipo = TipoConcepto::from($this->input('tipo'));
            if (! CatalogoCobros::esFijo($tipo) && ! $this->route('actividad')) {
                $mismo = ConceptoCobro::query()->where('nombre', $this->input('nombre'))->first();
                if ($mismo && CatalogoCobros::esFijo($mismo->tipo)) {
                    $v->errors()->add('nombre', "Ya existe «{$mismo->nombre}» como {$mismo->tipo->etiqueta()}: usa otro nombre.");
                }
            }
        }];
    }

    /** Actividad con precios por sección o por sexo: se editan en su detalle, no aquí. */
    public function precioAvanzado(): bool
    {
        $a = $this->route('actividad');

        return $a instanceof Actividad && ! CatalogoCobros::esSimple($a->costos()->get());
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Elige qué se cobra.',
            'tipo.enum' => 'Elige qué se cobra.',
            'nombre.required' => 'Escribe el nombre del cobro.',
            'nombre.max' => 'El nombre admite hasta 100 caracteres.',
            'nombre.unique' => 'Ya hay un cobro con ese nombre.',
            'fecha.date' => 'Escribe una fecha válida.',
            'modo.in' => 'Elige cómo es el precio.',
            'monto.required_if' => 'Escribe el precio.',
            'monto.numeric' => 'Escribe un monto válido.',
            'monto.gt' => 'El precio debe ser mayor que cero.',
            'monto.max' => 'El monto es demasiado grande.',
            'monto.decimal' => 'Usa como máximo 2 decimales.',
            'montos.*.numeric' => 'Monto no válido.',
            'montos.*.gt' => 'Debe ser mayor que cero.',
            'montos.*.decimal' => 'Máximo 2 decimales.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return [
            'tipo' => TipoConcepto::from($this->input('tipo')),
            'nombre' => $this->input('nombre'),
            'fecha' => $this->input('fecha') ?: null,
            'obligatoria' => $this->boolean('obligatoria'),
            'modo' => $this->input('modo'),
            'monto' => $this->input('monto'),
            'montos' => $this->input('montos', []),
        ];
    }
}
