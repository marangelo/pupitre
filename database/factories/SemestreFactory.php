<?php

namespace Database\Factories;

use App\Models\PeriodoLectivo;
use App\Models\Semestre;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Solo datos inventados (pruebas y desarrollo). Semestre 1: febrero a junio; semestre 2: julio a noviembre
 * del año del periodo. (periodo_id, numero) es único: para el segundo usar segundo().
 *
 * @extends Factory<Semestre>
 */
class SemestreFactory extends Factory
{
    protected $model = Semestre::class;

    public function definition(): array
    {
        return [
            'periodo_id' => PeriodoLectivo::factory(),
            'numero' => 1,
            'fecha_inicio' => fn (array $a) => self::anio($a).($a['numero'] == 1 ? '-02-01' : '-07-01'),
            'fecha_fin' => fn (array $a) => self::anio($a).($a['numero'] == 1 ? '-06-30' : '-11-30'),
        ];
    }

    public function segundo(): static
    {
        return $this->state(['numero' => 2]);
    }

    private static function anio(array $a): int
    {
        return Carbon::parse(PeriodoLectivo::whereKey($a['periodo_id'])->value('fecha_inicio'))->year;
    }
}
