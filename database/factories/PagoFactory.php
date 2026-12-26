<?php

namespace Database\Factories;

use App\Enums\MetodoPago;
use App\Models\Encargado;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). fecha_pago se envía siempre
 * (la base no tiene valor automático). Para repartirlo entre cargos usar PagoDetalle.
 *
 * @extends Factory<Pago>
 */
class PagoFactory extends Factory
{
    protected $model = Pago::class;

    public function definition(): array
    {
        return [
            'numero_recibo' => fake()->unique()->numerify('R-########'),
            'encargado_id' => null,
            'fecha_pago' => now()->toDateString(),
            'metodo' => MetodoPago::Efectivo,
            'referencia' => null,
            'registrado_por' => Usuario::factory(),
            'anulado' => false,
            'anulado_por' => null,
            'observaciones' => null,
        ];
    }

    public function deEncargado(?Encargado $encargado = null): static
    {
        return $this->state(['encargado_id' => $encargado ?? Encargado::factory()]);
    }

    public function porTransferencia(): static
    {
        return $this->state(['metodo' => MetodoPago::Transferencia, 'referencia' => fake()->numerify('TRF-##########')]);
    }

    public function anulado(): static
    {
        return $this->state(['anulado' => true, 'anulado_por' => Usuario::factory()]);
    }
}
