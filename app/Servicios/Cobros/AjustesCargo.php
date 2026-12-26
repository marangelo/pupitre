<?php

namespace App\Servicios\Cobros;

use App\Models\Cargo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cambios a un cargo ya generado: descuento (beca o rebaja) y anulación.
 * Los cargos se anulan, no se borran (regla 6).
 */
final class AjustesCargo
{
    public function __construct(private readonly Saldos $saldos) {}

    /** 0 ≤ descuento ≤ monto, y el descuento no puede dejar el saldo negativo (lo ya pagado). */
    public function aplicarDescuento(Cargo $cargo, string|float $descuento): void
    {
        DB::transaction(function () use ($cargo, $descuento) {
            $c = Cargo::query()->whereKey($cargo->id)->lockForUpdate()->firstOrFail();
            if ($c->anulado) {
                throw ValidationException::withMessages(['descuento' => 'El cargo está anulado.']);
            }

            $nuevo = RegistroPagos::centavos($descuento);
            $monto = RegistroPagos::centavos($c->monto);
            $pagado = $monto - RegistroPagos::centavos($c->descuento) - RegistroPagos::centavos($this->saldos->saldoDeCargo($c->id));

            if ($nuevo < 0 || $nuevo > $monto) {
                throw ValidationException::withMessages(['descuento' => 'El descuento debe estar entre C$0.00 y el monto del cargo ('.dinero($c->monto).').']);
            }
            if ($monto - $nuevo < $pagado) {
                throw ValidationException::withMessages(['descuento' => 'Ya se pagaron '.dinero($pagado / 100).': el descuento no puede ser mayor que '.dinero(($monto - $pagado) / 100).'.']);
            }

            $c->forceFill(['descuento' => number_format($nuevo / 100, 2, '.', '')])->save();
        });
    }

    /** Anula el cargo si no tiene pagos aplicados de recibos vigentes. */
    public function anular(Cargo $cargo, string $motivo): void
    {
        DB::transaction(function () use ($cargo, $motivo) {
            $c = Cargo::query()->whereKey($cargo->id)->lockForUpdate()->firstOrFail();
            if ($c->anulado) {
                throw ValidationException::withMessages(['motivo' => 'El cargo ya estaba anulado.']);
            }

            $conPagos = DB::table('pago_detalles as d')
                ->join('pagos as p', 'p.id', '=', 'd.pago_id')
                ->where('d.cargo_id', $c->id)
                ->where('p.anulado', 0)
                ->exists();
            if ($conPagos) {
                throw ValidationException::withMessages(['motivo' => 'El cargo tiene pagos aplicados. Anula primero esos recibos.']);
            }

            // No hay columna de motivo: se anota al final de la descripción (máx. 150 caracteres).
            $nota = ' · Anulado: '.trim($motivo);
            $c->forceFill([
                'anulado' => true,
                'descripcion' => mb_substr(mb_substr((string) $c->descripcion, 0, max(0, 150 - mb_strlen($nota))).$nota, 0, 150),
            ])->save();
        });
    }

    /** ¿Tiene pagos aplicados de recibos no anulados? (para mostrar u ocultar "Anular"). */
    public static function conPagosVigentes(array $cargoIds): array
    {
        return DB::table('pago_detalles as d')
            ->join('pagos as p', 'p.id', '=', 'd.pago_id')
            ->whereIn('d.cargo_id', $cargoIds ?: [0])
            ->where('p.anulado', 0)
            ->distinct()
            ->pluck('d.cargo_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
