<?php

namespace App\Servicios\Cobros;

use App\Enums\MetodoPago;
use App\Enums\Moneda;
use App\Models\Cargo;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\TurnoCaja;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra y anula recibos (regla 6: cargos = lo que se debe, pagos = lo que se recibe;
 * pago_detalles reparte el recibo). Un recibo puede cubrir varios cargos, también de hermanos,
 * y puede ser un abono.
 *
 * Se cobra siempre con caja abierta (Caja): el recibo queda en el turno de quien lo registra. En dólares
 * (solo efectivo) se recibe monto_recibido en US$ al tipo de cambio del turno y el vuelto se da en C$.
 *
 * Al registrar, los cargos se bloquean (SELECT … FOR UPDATE) antes de leer su saldo: si dos
 * cajeros cobran el mismo cargo a la vez, el segundo espera y ve el saldo ya rebajado.
 */
final class RegistroPagos
{
    public function __construct(private readonly Saldos $saldos, private readonly Caja $caja) {}

    /**
     * @param  array{encargado_id:?int, fecha_pago:string, metodo:string, referencia:?string, monto:string|float, observaciones:?string, aplicar:array<int|string, string|float|null>, moneda?:?string, recibido?:string|float|null}  $datos
     *
     * @throws ValidationException si lo aplicado supera un saldo o no suma el monto del recibo
     */
    public function registrar(array $datos, Usuario $cajero): Pago
    {
        $aplicar = [];
        foreach ($datos['aplicar'] ?? [] as $cargoId => $valor) {
            $centavos = self::centavos($valor);
            if ($centavos > 0) {
                $aplicar[(int) $cargoId] = $centavos;
            }
        }

        $monto = self::centavos($datos['monto']);
        if (! $this->caja->abiertaDe($cajero)) {
            throw ValidationException::withMessages(['caja' => 'Abre tu caja para registrar pagos.']);
        }
        if (! $aplicar) {
            throw ValidationException::withMessages(['aplicar' => 'Aplica el pago al menos a un cargo.']);
        }
        if (array_sum($aplicar) !== $monto) {
            throw ValidationException::withMessages([
                'monto' => 'Lo aplicado a los cargos ('.dinero(array_sum($aplicar) / 100).') debe sumar el monto del recibo ('.dinero($monto / 100).').',
            ]);
        }

        for ($intento = 1; ; $intento++) {
            try {
                return DB::transaction(fn () => $this->guardar($datos, $aplicar, $cajero));
            } catch (QueryException $e) {
                // Dos recibos con el mismo número a la vez (índice único): se reintenta con el siguiente.
                if ($intento >= 3 || ($e->errorInfo[1] ?? null) !== 1062) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Moneda, lo recibido, el tipo de cambio y el vuelto (C$). $total en centavos de C$.
     *
     * @return array{0: Moneda, 1: ?string, 2: ?string, 3: string}
     */
    private function efectivo(MetodoPago $metodo, array $datos, int $total, TurnoCaja $turno): array
    {
        $moneda = Moneda::tryFrom((string) ($datos['moneda'] ?? 'NIO')) ?? Moneda::Cordobas;
        $recibido = isset($datos['recibido']) && $datos['recibido'] !== '' ? self::centavos($datos['recibido']) : null;
        $fmt = fn (int $c) => number_format($c / 100, 2, '.', '');

        if ($metodo !== MetodoPago::Efectivo) {
            if ($moneda === Moneda::Dolares) {
                throw ValidationException::withMessages(['moneda' => 'Los dólares solo se reciben en efectivo.']);
            }

            return [Moneda::Cordobas, null, null, '0.00'];
        }

        if ($moneda === Moneda::Dolares) {
            if (! $recibido) {
                throw ValidationException::withMessages(['recibido' => 'Escribe cuántos dólares entregó.']);
            }
            $equivalente = (int) round($recibido * (float) $turno->tipo_cambio);
            if ($equivalente < $total) {
                throw ValidationException::withMessages(['recibido' => Moneda::Dolares->formato($recibido / 100).' equivalen a '.dinero($equivalente / 100).': no alcanzan para '.dinero($total / 100).'.']);
            }

            return [Moneda::Dolares, $fmt($recibido), (string) $turno->tipo_cambio, $fmt($equivalente - $total)];
        }

        if ($recibido !== null && $recibido < $total) {
            throw ValidationException::withMessages(['recibido' => 'Entregó '.dinero($recibido / 100).': no alcanza para '.dinero($total / 100).'.']);
        }

        return [Moneda::Cordobas, $recibido !== null ? $fmt($recibido) : null, null, $fmt($recibido !== null ? $recibido - $total : 0)];
    }

    /** Anula un recibo (no se borra). Los cargos recuperan su saldo solos: el saldo se calcula. */
    public function anular(Pago $pago, Usuario $quien, string $motivo, ?Carbon $cuando = null): void
    {
        DB::transaction(function () use ($pago, $quien, $motivo, $cuando) {
            $p = Pago::query()->whereKey($pago->id)->lockForUpdate()->firstOrFail();
            if ($p->anulado) {
                throw ValidationException::withMessages(['motivo' => "El recibo {$p->numero_recibo} ya estaba anulado."]);
            }

            // No hay columnas anulado_en ni motivo: se anotan en observaciones.
            $nota = 'Anulado el '.($cuando ?? now())->format('d/m/Y H:i')." por {$quien->nombre}: ".trim($motivo);
            $p->forceFill([
                'anulado' => true,
                'anulado_por' => $quien->id,
                'observaciones' => trim(($p->observaciones ? $p->observaciones."\n" : '').$nota),
            ])->save();
        });
    }

    /** Siguiente número de recibo: prefijo + correlativo con ceros (R-000001). */
    public function siguienteNumero(): string
    {
        $prefijo = (string) config('cobros.recibo_prefijo', 'R-');
        $digitos = (int) config('cobros.recibo_digitos', 6);
        $largo = mb_strlen($prefijo);

        $ultimo = (int) DB::table('pagos')
            ->where('numero_recibo', 'like', str_replace(['%', '_'], ['\%', '\_'], $prefijo).'%')
            ->whereRaw('SUBSTRING(numero_recibo, ?) REGEXP \'^[0-9]+$\'', [$largo + 1])
            ->lockForUpdate()
            ->max(DB::raw('CAST(SUBSTRING(numero_recibo, '.($largo + 1).') AS UNSIGNED)'));

        return $prefijo.str_pad((string) ($ultimo + 1), $digitos, '0', STR_PAD_LEFT);
    }

    /** '1,234.5' | 1234.5 → 123450 */
    public static function centavos(string|float|int|null $valor): int
    {
        if ($valor === null || $valor === '') {
            return 0;
        }

        return (int) round(((float) str_replace(',', '', (string) $valor)) * 100);
    }

    /** @param  array<int, int>  $aplicar  cargo_id => centavos */
    private function guardar(array $datos, array $aplicar, Usuario $cajero): Pago
    {
        $ids = array_keys($aplicar);

        // Bloqueo de los cargos: nadie más aplica pagos a estos cargos hasta terminar.
        $cargos = Cargo::query()->whereIn('id', $ids)->lockForUpdate()->get(['id', 'descripcion', 'anulado'])->keyBy('id');
        $saldos = $this->saldos->saldosEnCentavos($ids);

        $errores = [];
        foreach ($aplicar as $cargoId => $centavos) {
            $cargo = $cargos->get($cargoId);
            if (! $cargo || $cargo->anulado) {
                $errores["aplicar.{$cargoId}"] = 'El cargo no existe o está anulado.';

                continue;
            }
            $saldo = $saldos[$cargoId] ?? 0;
            if ($centavos > $saldo) {
                $errores["aplicar.{$cargoId}"] = 'No puedes aplicar '.dinero($centavos / 100).': el saldo de «'.($cargo->descripcion ?? 'este cargo').'» es '.dinero($saldo / 100).'.';
            }
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        // La caja debe seguir abierta (se bloquea: el cierre espera a que termine este recibo).
        $turno = TurnoCaja::query()->abiertos()->where('usuario_id', $cajero->id)->lockForUpdate()->first();
        if (! $turno) {
            throw ValidationException::withMessages(['caja' => 'Abre tu caja para registrar pagos.']);
        }

        $metodo = MetodoPago::from($datos['metodo']);
        [$moneda, $recibido, $tipoCambio, $vuelto] = $this->efectivo($metodo, $datos, array_sum($aplicar), $turno);
        $pago = Pago::create([
            'numero_recibo' => $this->siguienteNumero(),
            'encargado_id' => $datos['encargado_id'] ?? null,
            'fecha_pago' => $datos['fecha_pago'],
            'metodo' => $metodo,
            'referencia' => $metodo === MetodoPago::Efectivo ? null : ($datos['referencia'] ?? null),
            'registrado_por' => $cajero->id,
            'observaciones' => $datos['observaciones'] ?? null,
            'turno_id' => $turno->id,
            'moneda' => $moneda,
            'monto_recibido' => $recibido,
            'tipo_cambio' => $tipoCambio,
            'vuelto' => $vuelto,
        ]);

        foreach ($aplicar as $cargoId => $centavos) {
            PagoDetalle::create([
                'pago_id' => $pago->id,
                'cargo_id' => $cargoId,
                'monto_aplicado' => number_format($centavos / 100, 2, '.', ''),
            ]);
        }

        return $pago;
    }
}
