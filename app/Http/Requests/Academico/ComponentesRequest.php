<?php

namespace App\Http\Requests\Academico;

use App\Models\Evaluacion;
use App\Models\PeriodoLectivo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Componentes de nota de un año (Acumulativo, Examen…). Deben sumar 100. */
class ComponentesRequest extends FormRequest
{
    use ValidaComponentes;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->limpiarComponentes();
    }

    public function rules(): array
    {
        return $this->reglasComponentes();
    }

    public function messages(): array
    {
        return $this->mensajesComponentes();
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $this->revisarSuma($v);
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            /** @var PeriodoLectivo $periodo */
            $periodo = $this->route('periodo');
            $actuales = $periodo->componentesNota()->pluck('nombre', 'id');
            $enviados = collect($this->input('componentes'))->pluck('id')->filter()->map(fn ($id) => (int) $id);

            if ($enviados->diff($actuales->keys())->isNotEmpty()) {
                $v->errors()->add('componentes', 'Uno de los componentes no pertenece a este año. Recarga la página.');

                return;
            }

            $quitados = $actuales->keys()->diff($enviados);
            $usados = $quitados->isEmpty() ? collect() : Evaluacion::whereIn('componente_id', $quitados)->distinct()->pluck('componente_id');
            foreach ($usados as $id) {
                $v->errors()->add('componentes', "No se puede quitar «{$actuales[$id]}»: ya tiene evaluaciones registradas.");
            }
        }];
    }

    /** @return list<array{id:?int, nombre:string, porcentaje:numeric}> */
    public function componentes(): array
    {
        return array_values($this->validated('componentes'));
    }
}
