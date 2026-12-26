<?php

namespace Database\Factories;

use App\Models\Actividad;
use App\Models\Cargo;
use App\Models\ConceptoCobro;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Solo datos inventados (pruebas y desarrollo). fecha_emision se envía siempre
 * (la base no tiene valor automático).
 *
 * @extends Factory<Cargo>
 */
class CargoFactory extends Factory
{
    protected $model = Cargo::class;

    public function definition(): array
    {
        return [
            'matricula_id' => Matricula::factory(),
            'concepto_id' => ConceptoCobro::factory(),
            'actividad_id' => null,
            'mes' => null,
            'descripcion' => null,
            'monto' => fake()->randomFloat(2, 100, 2000),
            'descuento' => 0,
            'fecha_emision' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(30)->toDateString(),
            'anulado' => false,
        ];
    }

    /** Mensualidad del mes indicado (Y-m; el mes actual si no se indica), vence el día 15. */
    public function mensualidad(?string $mes = null): static
    {
        $primero = $mes ? Carbon::parse("{$mes}-01") : now()->startOfMonth();

        return $this->state([
            'concepto_id' => ConceptoCobro::factory()->mensualidad(),
            'mes' => $primero->toDateString(),
            'fecha_vencimiento' => $primero->copy()->day(15)->toDateString(),
        ]);
    }

    /** Cargo de una actividad; si no se indica, se crea una en el periodo de la matrícula. */
    public function deActividad(?Actividad $actividad = null): static
    {
        return $this->state([
            'concepto_id' => ConceptoCobro::factory()->actividad(),
            'actividad_id' => $actividad ?? fn (array $a) => Actividad::factory()->state(['periodo_id' => Matricula::whereKey($a['matricula_id'])->value('periodo_id')]),
        ]);
    }

    /** Beca o rebaja de la mitad del monto. */
    public function conDescuento(): static
    {
        return $this->state(['descuento' => fn (array $a) => round($a['monto'] / 2, 2)]);
    }

    public function anulado(): static
    {
        return $this->state(['anulado' => true]);
    }
}
