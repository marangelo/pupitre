<?php

namespace Database\Factories;

use App\Models\Corte;
use App\Models\Semestre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). Por defecto es el primer corte de su semestre
 * (1 en el semestre 1, 3 en el semestre 2) y ocupa sus dos primeros meses; segundo() es el otro.
 *
 * @extends Factory<Corte>
 */
class CorteFactory extends Factory
{
    protected $model = Corte::class;

    public function definition(): array
    {
        return [
            'semestre_id' => Semestre::factory(),
            'numero' => fn (array $a) => self::semestre($a)->numero * 2 - 1,
            'fecha_inicio' => fn (array $a) => $a['numero'] % 2 === 1
                ? self::semestre($a)->fecha_inicio->toDateString()
                : self::semestre($a)->fecha_inicio->addMonths(2)->toDateString(),
            'fecha_fin' => fn (array $a) => $a['numero'] % 2 === 1
                ? self::semestre($a)->fecha_inicio->addMonths(2)->subDay()->toDateString()
                : self::semestre($a)->fecha_fin->toDateString(),
            'cerrado' => false,
        ];
    }

    /** Segundo corte del semestre (2 o 4). */
    public function segundo(): static
    {
        return $this->state(['numero' => fn (array $a) => self::semestre($a)->numero * 2]);
    }

    public function cerrado(): static
    {
        return $this->state(['cerrado' => true]);
    }

    private static function semestre(array $a): Semestre
    {
        return Semestre::findOrFail($a['semestre_id']);
    }
}
