<?php

namespace Database\Factories;

use App\Enums\Sexo;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). Por defecto es un precio general
 * (sin grado, sin sección, sin sexo). Grado y sección no pueden ir juntos.
 *
 * @extends Factory<ActividadCosto>
 */
class ActividadCostoFactory extends Factory
{
    protected $model = ActividadCosto::class;

    public function definition(): array
    {
        return [
            'actividad_id' => Actividad::factory(),
            'concepto_id' => ConceptoCobro::factory()->actividad(),
            'grado_id' => null,
            'seccion_id' => null,
            'sexo' => null,
            'monto' => fake()->randomFloat(2, 50, 1500),
        ];
    }

    public function paraGrado(?Grado $grado = null): static
    {
        return $this->state(['grado_id' => $grado ?? Grado::factory(), 'seccion_id' => null]);
    }

    /** Precio de una sección; si no se indica, se crea una en el periodo de la actividad. */
    public function paraSeccion(?Seccion $seccion = null): static
    {
        return $this->state([
            'grado_id' => null,
            'seccion_id' => $seccion ?? fn (array $a) => Seccion::factory()->state(['periodo_id' => Actividad::whereKey($a['actividad_id'])->value('periodo_id')]),
        ]);
    }

    public function paraSexo(Sexo $sexo): static
    {
        return $this->state(['sexo' => $sexo]);
    }
}
