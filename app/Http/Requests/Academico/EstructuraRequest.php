<?php

namespace App\Http\Requests\Academico;

use App\Models\PeriodoLectivo;
use Illuminate\Validation\Validator;

/** Asistente "Crear estructura del año": fechas de semestres y cortes + componentes (si el año aún no tiene). */
class EstructuraRequest extends CalendarioRequest
{
    use ValidaComponentes;

    protected function prepareForValidation(): void
    {
        $this->limpiarComponentes();
    }

    private function pideComponentes(): bool
    {
        $periodo = $this->route('periodo');

        return $periodo instanceof PeriodoLectivo && ! $periodo->componentesNota()->exists();
    }

    public function rules(): array
    {
        return parent::rules() + ($this->pideComponentes() ? $this->reglasComponentes() : []);
    }

    public function messages(): array
    {
        return parent::messages() + $this->mensajesComponentes();
    }

    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $v) {
                if ($this->route('periodo')->semestres()->exists()) {
                    $v->errors()->add('semestres', 'Este año ya tiene su estructura.');
                }
                if ($this->pideComponentes()) {
                    $this->revisarSuma($v);
                }
            },
        ];
    }

    /** @return list<array{nombre:string, porcentaje:numeric}> */
    public function componentes(): array
    {
        return $this->pideComponentes() ? array_values((array) $this->validated('componentes', [])) : [];
    }
}
