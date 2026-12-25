<?php

namespace Database\Factories;

use App\Models\Cargo;
use App\Models\Pago;
use App\Models\PagoDetalle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). Por defecto aplica una parte del cargo,
 * sin pasar de monto - descuento (no revisa otros pagos: el saldo lo calcula la aplicación).
 *
 * @extends Factory<PagoDetalle>
 */
class PagoDetalleFactory extends Factory
{
    protected $model = PagoDetalle::class;

    public function definition(): array
    {
        return [
            'pago_id' => Pago::factory(),
            'cargo_id' => Cargo::factory(),
            'monto_aplicado' => function (array $a) {
                $cargo = Cargo::findOrFail($a['cargo_id']);

                return fake()->randomFloat(2, 1, (float) $cargo->monto - (float) $cargo->descuento);
            },
        ];
    }
}
