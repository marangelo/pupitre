<?php

namespace App\Http\Requests\Academico;

use Illuminate\Validation\Validator;

/**
 * Componentes de nota (tabla componentes_nota) enviados como filas componentes[i][id|nombre|porcentaje].
 * La base no lo valida: 0 < porcentaje <= 100, y los de un año suman 100.
 */
trait ValidaComponentes
{
    /** Quita las filas vacías (sin nombre ni porcentaje). */
    protected function limpiarComponentes(): void
    {
        if (! is_array($this->input('componentes'))) {
            return;
        }
        $filas = array_values(array_filter($this->input('componentes'), fn ($f) => is_array($f)
            && (trim((string) ($f['nombre'] ?? '')) !== '' || trim((string) ($f['porcentaje'] ?? '')) !== '')));
        $this->merge(['componentes' => array_map(fn ($f) => ['nombre' => trim((string) ($f['nombre'] ?? ''))] + $f, $filas)]);
    }

    /** @return array<string, mixed> */
    protected function reglasComponentes(bool $requeridos = true): array
    {
        return [
            'componentes' => [$requeridos ? 'required' : 'nullable', 'array', $requeridos ? 'min:1' : 'min:0', 'max:10'],
            'componentes.*.id' => ['nullable', 'integer'],
            'componentes.*.nombre' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'componentes.*.porcentaje' => ['required', 'numeric', 'gt:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    protected function mensajesComponentes(): array
    {
        return [
            'componentes.required' => 'Agrega al menos un componente.',
            'componentes.*.nombre.required' => 'Cada componente necesita un nombre.',
            'componentes.*.nombre.distinct' => 'Hay dos componentes con el mismo nombre.',
            'componentes.*.porcentaje.required' => 'Cada componente necesita su porcentaje.',
            'componentes.*.porcentaje.gt' => 'El porcentaje debe ser mayor que 0.',
            'componentes.*.porcentaje.max' => 'El porcentaje no puede pasar de 100.',
            'componentes.*.porcentaje.numeric' => 'El porcentaje debe ser un número.',
        ];
    }

    protected function revisarSuma(Validator $v): void
    {
        $filas = (array) $this->input('componentes', []);
        if ($filas === [] || $v->errors()->hasAny(['componentes', 'componentes.*'])) {
            return;
        }
        $suma = round(array_sum(array_map(fn ($f) => (float) $f['porcentaje'], $filas)), 2);
        if (abs($suma - 100) > 0.001) {
            $v->errors()->add('componentes', 'Los porcentajes deben sumar 100; ahora suman '.rtrim(rtrim(number_format($suma, 2, '.', ''), '0'), '.').'.');
        }
    }
}
