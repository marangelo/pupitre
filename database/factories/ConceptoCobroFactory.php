<?php

namespace Database\Factories;

use App\Enums\TipoConcepto;
use App\Models\ConceptoCobro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). nombre es único.
 *
 * @extends Factory<ConceptoCobro>
 */
class ConceptoCobroFactory extends Factory
{
    protected $model = ConceptoCobro::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->numerify('Concepto de cobro #####'),
            'tipo' => TipoConcepto::Otro,
            'activo' => true,
        ];
    }

    public function tipo(TipoConcepto $tipo): static
    {
        return $this->state(['tipo' => $tipo]);
    }

    public function matricula(): static
    {
        return $this->tipo(TipoConcepto::Matricula);
    }

    public function papeleria(): static
    {
        return $this->tipo(TipoConcepto::Papeleria);
    }

    public function mensualidad(): static
    {
        return $this->tipo(TipoConcepto::Mensualidad);
    }

    public function actividad(): static
    {
        return $this->tipo(TipoConcepto::Actividad);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
