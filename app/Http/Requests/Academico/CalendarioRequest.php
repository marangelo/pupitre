<?php

namespace App\Http\Requests\Academico;

use App\Models\PeriodoLectivo;
use App\Servicios\Academico\EstructuraAnio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Fechas de los 2 semestres y los 4 cortes de un año.
 *
 * Validaciones que la base no aplica (docs/reglas-de-negocio.md): fecha_fin >= fecha_inicio en semestres y cortes.
 * Además: cada semestre dentro del año, el II después del I, y cada corte dentro de su semestre sin cruzarse con el otro.
 */
class CalendarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->reglasFechas();
    }

    /** @return array<string, list<string>> */
    protected function reglasFechas(): array
    {
        $reglas = [];
        foreach (EstructuraAnio::SEMESTRES as $n) {
            $reglas["semestres.{$n}.fecha_inicio"] = ['required', 'date'];
            $reglas["semestres.{$n}.fecha_fin"] = ['required', 'date', "after_or_equal:semestres.{$n}.fecha_inicio"];
        }
        foreach (array_keys(EstructuraAnio::CORTES) as $n) {
            $reglas["cortes.{$n}.fecha_inicio"] = ['required', 'date'];
            $reglas["cortes.{$n}.fecha_fin"] = ['required', 'date', "after_or_equal:cortes.{$n}.fecha_inicio"];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        $romanos = [1 => 'I', 2 => 'II'];
        $nombres = [];
        foreach (EstructuraAnio::SEMESTRES as $n) {
            $nombres["semestres.{$n}.fecha_inicio"] = "inicio del semestre {$romanos[$n]}";
            $nombres["semestres.{$n}.fecha_fin"] = "fin del semestre {$romanos[$n]}";
        }
        foreach (array_keys(EstructuraAnio::CORTES) as $n) {
            $nombres["cortes.{$n}.fecha_inicio"] = "inicio del corte {$n}";
            $nombres["cortes.{$n}.fecha_fin"] = "fin del corte {$n}";
        }

        return $nombres;
    }

    public function messages(): array
    {
        $mensajes = [];
        foreach (array_keys($this->reglasFechas()) as $campo) {
            $mensajes["{$campo}.after_or_equal"] = 'El :attribute no puede ser anterior a su inicio.';
            $mensajes["{$campo}.required"] = 'Falta la fecha de :attribute.';
            $mensajes["{$campo}.date"] = 'La fecha de :attribute no es válida.';
        }

        return $mensajes;
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->revisarFechas($v)];
    }

    private function revisarFechas(Validator $v): void
    {
        if ($v->errors()->isNotEmpty()) {
            return;
        }
        [$inicioAnio, $finAnio] = $this->limitesDelAnio();
        $f = fn (string $clave) => Carbon::parse($this->input($clave))->startOfDay();
        $romanos = [1 => 'I', 2 => 'II'];

        foreach (EstructuraAnio::SEMESTRES as $n) {
            if ($f("semestres.{$n}.fecha_inicio")->lt($inicioAnio) || $f("semestres.{$n}.fecha_fin")->gt($finAnio)) {
                $v->errors()->add("semestres.{$n}.fecha_inicio", "El semestre {$romanos[$n]} debe quedar dentro del año ({$this->rango($inicioAnio, $finAnio)}).");
            }
        }
        if ($f('semestres.2.fecha_inicio')->lte($f('semestres.1.fecha_fin'))) {
            $v->errors()->add('semestres.2.fecha_inicio', 'El semestre II debe empezar después de que termine el semestre I.');
        }

        foreach (EstructuraAnio::CORTES as $n => $s) {
            $desde = $f("semestres.{$s}.fecha_inicio");
            $hasta = $f("semestres.{$s}.fecha_fin");
            if ($f("cortes.{$n}.fecha_inicio")->lt($desde) || $f("cortes.{$n}.fecha_fin")->gt($hasta)) {
                $v->errors()->add("cortes.{$n}.fecha_inicio", "El corte {$n} debe caer dentro del semestre {$romanos[$s]} ({$this->rango($desde, $hasta)}).");
            }
        }
        foreach ([2, 4] as $n) {
            if ($f("cortes.{$n}.fecha_inicio")->lte($f('cortes.'.($n - 1).'.fecha_fin'))) {
                $v->errors()->add("cortes.{$n}.fecha_inicio", "El corte {$n} debe empezar después de que termine el corte ".($n - 1).'.');
            }
        }
    }

    /** Inicio y fin del año en el que deben caer las fechas: el del año de la ruta. */
    protected function limitesDelAnio(): array
    {
        /** @var PeriodoLectivo $periodo */
        $periodo = $this->route('periodo');

        return [Carbon::parse($periodo->fecha_inicio)->startOfDay(), Carbon::parse($periodo->fecha_fin)->startOfDay()];
    }

    private function rango($desde, $hasta): string
    {
        return Carbon::parse($desde)->format('d/m/Y').' a '.Carbon::parse($hasta)->format('d/m/Y');
    }

    /** @return array<int, array{fecha_inicio:string, fecha_fin:string}> */
    public function semestres(): array
    {
        return $this->fechas('semestres', EstructuraAnio::SEMESTRES);
    }

    /** @return array<int, array{fecha_inicio:string, fecha_fin:string}> */
    public function cortes(): array
    {
        return $this->fechas('cortes', array_keys(EstructuraAnio::CORTES));
    }

    /** @param  list<int>  $numeros */
    private function fechas(string $clave, array $numeros): array
    {
        $r = [];
        foreach ($numeros as $n) {
            $r[$n] = [
                'fecha_inicio' => Carbon::parse($this->input("{$clave}.{$n}.fecha_inicio"))->toDateString(),
                'fecha_fin' => Carbon::parse($this->input("{$clave}.{$n}.fecha_fin"))->toDateString(),
            ];
        }

        return $r;
    }
}
