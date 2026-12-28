<?php

namespace App\Servicios\Cobros;

use App\Enums\MetodoPago;
use App\Enums\Moneda;
use App\Enums\Rol;
use App\Models\CajaSalida;
use App\Models\TurnoCaja;
use App\Models\TurnoConteo;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Caja: apertura, salidas de efectivo, cierre y revisión (config/caja.php, docs/reglas-de-negocio.md).
 *
 *  - Cada usuario que cobra (caja o administrador) tiene su caja; solo una abierta a la vez.
 *    La abre la cajera o un administrador por ella, contando el fondo por billetes y monedas y
 *    fijando el tipo de cambio del turno.
 *  - Sin caja abierta no se registran pagos (RegistroPagos usa abiertaDe()).
 *  - Efectivo esperado al cerrar:
 *      C$  = fondo C$ + recibos en efectivo en C$ − vuelto de los pagos en dólares − salidas en C$
 *      US$ = fondo US$ + dólares recibidos en efectivo − salidas en US$
 *    Los recibos anulados no cuentan. Transferencias, depósitos y tarjetas se informan, no se cuentan.
 *  - Al cerrar se guarda lo esperado (acta del cierre): anular después un recibo no cambia el cierre.
 *  - Lo cierra la cajera (o un administrador); un administrador lo marca como revisado.
 */
final class Caja
{
    /** Caja abierta del usuario, o null. */
    public function abiertaDe(Usuario|int $usuario): ?TurnoCaja
    {
        $id = $usuario instanceof Usuario ? $usuario->id : $usuario;

        return TurnoCaja::query()->abiertos()->where('usuario_id', $id)->latest('abierto_en')->first();
    }

    /** ¿Puede $quien manejar (salidas, cierre) la caja de otro? Solo la dueña o un administrador. */
    public static function puedeManejar(Usuario $quien, TurnoCaja $turno): bool
    {
        return $quien->id === $turno->usuario_id || $quien->tieneRol(Rol::Administrador);
    }

    /**
     * Abre la caja de $cajera. $conteo: ['NIO' => [denominación => cantidad], 'USD' => […]].
     *
     * @throws ValidationException si ya tiene una abierta o $quien no puede abrirla
     */
    public function abrir(Usuario $cajera, Usuario $quien, string|float $tipoCambio, array $conteo, ?Carbon $cuando = null): TurnoCaja
    {
        if ($cajera->id !== $quien->id && ! $quien->tieneRol(Rol::Administrador)) {
            throw ValidationException::withMessages(['usuario_id' => 'Solo un administrador puede abrir la caja de otra persona.']);
        }
        if (! $cajera->activo || ! $cajera->tieneRol(Rol::Caja, Rol::Administrador)) {
            throw ValidationException::withMessages(['usuario_id' => 'Esa persona no cobra: necesita el rol caja o administrador.']);
        }

        return DB::transaction(function () use ($cajera, $quien, $tipoCambio, $conteo, $cuando) {
            // Bloquea al usuario: dos aperturas a la vez no dejan dos cajas abiertas.
            Usuario::query()->whereKey($cajera->id)->lockForUpdate()->first();
            if ($this->abiertaDe($cajera)) {
                throw ValidationException::withMessages(['usuario_id' => "{$cajera->nombre} ya tiene una caja abierta: ciérrala primero."]);
            }

            $turno = TurnoCaja::create([
                'usuario_id' => $cajera->id,
                'abierto_por' => $quien->id,
                'abierto_en' => ($cuando ?? now())->toDateTimeString(),
                'tipo_cambio' => number_format((float) $tipoCambio, 4, '.', ''),
            ]);
            $this->guardarConteo($turno, 'apertura', $conteo);

            return $turno;
        });
    }

    /**
     * Salida de efectivo (depósito, entrega, gasto). No puede dejar la caja en negativo.
     *
     * @throws ValidationException
     */
    public function registrarSalida(TurnoCaja $turno, Usuario $quien, Moneda $moneda, string|float $monto, string $motivo, ?Carbon $cuando = null): CajaSalida
    {
        return DB::transaction(function () use ($turno, $quien, $moneda, $monto, $motivo, $cuando) {
            $t = $this->bloquearAbierta($turno, $quien);
            $centavos = (int) round((float) $monto * 100);
            $disponible = (int) round($this->resumen($t)['esperado'][$moneda->value] * 100);
            if ($centavos > $disponible) {
                throw ValidationException::withMessages(['monto' => 'En la caja solo hay '.$moneda->formato($disponible / 100).' en efectivo.']);
            }

            return CajaSalida::create([
                'turno_id' => $t->id,
                'moneda' => $moneda,
                'monto' => number_format($centavos / 100, 2, '.', ''),
                'motivo' => trim($motivo),
                'registrado_por' => $quien->id,
                'registrado_en' => ($cuando ?? now())->toDateTimeString(),
            ]);
        });
    }

    /** Anula una salida mientras la caja sigue abierta (no se borra). */
    public function anularSalida(CajaSalida $salida, Usuario $quien): void
    {
        DB::transaction(function () use ($salida, $quien) {
            $this->bloquearAbierta($salida->turno, $quien);
            $s = CajaSalida::query()->whereKey($salida->id)->lockForUpdate()->firstOrFail();
            if ($s->anulado) {
                throw ValidationException::withMessages(['salida' => 'Esa salida ya estaba anulada.']);
            }
            $s->update(['anulado' => true]);
        });
    }

    /**
     * Cierra la caja con el conteo final. Guarda lo esperado (acta del cierre).
     *
     * @throws ValidationException
     */
    public function cerrar(TurnoCaja $turno, Usuario $quien, array $conteo, ?string $observaciones = null, ?Carbon $cuando = null): TurnoCaja
    {
        return DB::transaction(function () use ($turno, $quien, $conteo, $observaciones, $cuando) {
            $t = $this->bloquearAbierta($turno, $quien);
            $esperado = $this->resumen($t)['esperado'];
            $this->guardarConteo($t, 'cierre', $conteo);
            $t->update([
                'cerrado_por' => $quien->id,
                'cerrado_en' => ($cuando ?? now())->toDateTimeString(),
                'esperado_cordobas' => number_format($esperado['NIO'], 2, '.', ''),
                'esperado_dolares' => number_format($esperado['USD'], 2, '.', ''),
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
            ]);

            return $t->refresh();
        });
    }

    /** Un administrador revisa un cierre. */
    public function revisar(TurnoCaja $turno, Usuario $admin, ?string $nota = null, ?Carbon $cuando = null): void
    {
        if (! $admin->tieneRol(Rol::Administrador)) {
            throw ValidationException::withMessages(['nota_revision' => 'Solo un administrador revisa los cierres.']);
        }
        if ($turno->abierto()) {
            throw ValidationException::withMessages(['nota_revision' => 'La caja sigue abierta: primero se cierra.']);
        }
        if ($turno->revisado_en) {
            throw ValidationException::withMessages(['nota_revision' => 'Este cierre ya fue revisado.']);
        }
        $turno->update([
            'revisado_por' => $admin->id,
            'revisado_en' => ($cuando ?? now())->toDateTimeString(),
            'nota_revision' => $nota !== null && trim($nota) !== '' ? mb_substr(trim($nota), 0, 255) : null,
        ]);
    }

    /** Total contado (por moneda) al abrir o al cerrar. @return array{NIO: float, USD: float} */
    public function totalConteo(TurnoCaja $turno, string $momento): array
    {
        $filas = DB::table('turno_conteos')->where('turno_id', $turno->id)->where('momento', $momento)
            ->groupBy('moneda')->selectRaw('moneda, SUM(denominacion * cantidad) AS total')->pluck('total', 'moneda');

        return ['NIO' => round((float) ($filas['NIO'] ?? 0), 2), 'USD' => round((float) ($filas['USD'] ?? 0), 2)];
    }

    /** Conteo por denominación. @return array{NIO: array<string, int>, USD: array<string, int>} */
    public function conteo(TurnoCaja $turno, string $momento): array
    {
        $r = ['NIO' => [], 'USD' => []];
        foreach (TurnoConteo::query()->where('turno_id', $turno->id)->where('momento', $momento)->get() as $c) {
            $r[$c->moneda->value][self::clave($c->denominacion)] = $c->cantidad;
        }

        return $r;
    }

    /**
     * Lo que se movió en la caja (en SQL, sin traer recibos a PHP).
     *
     * @return array{fondo: array{NIO: float, USD: float}, metodos: list<array{metodo: MetodoPago, moneda: Moneda, recibos: int, total: float, recibido: float, vuelto: float}>, recibos: int, total: float, anulados: int, efectivo_cordobas: float, dolares_recibidos: float, vuelto_dolares: float, salidas: array{NIO: float, USD: float}, esperado: array{NIO: float, USD: float}}
     */
    public function resumen(TurnoCaja $turno): array
    {
        $totales = DB::table('pago_detalles')->groupBy('pago_id')->selectRaw('pago_id, SUM(monto_aplicado) AS total');
        $filas = DB::table('pagos as p')->joinSub($totales, 't', 't.pago_id', '=', 'p.id')
            ->where('p.turno_id', $turno->id)->where('p.anulado', 0)
            ->groupBy('p.metodo', 'p.moneda')
            ->selectRaw('p.metodo, p.moneda, COUNT(*) AS recibos, SUM(t.total) AS total, SUM(COALESCE(p.monto_recibido, 0)) AS recibido, SUM(p.vuelto) AS vuelto')
            ->orderByRaw("FIELD(p.metodo, 'efectivo', 'transferencia', 'deposito', 'tarjeta'), p.moneda")
            ->get();

        $metodos = $filas->map(fn ($f) => [
            'metodo' => MetodoPago::from($f->metodo),
            'moneda' => Moneda::from($f->moneda),
            'recibos' => (int) $f->recibos,
            'total' => round((float) $f->total, 2),
            'recibido' => round((float) $f->recibido, 2),
            'vuelto' => round((float) $f->vuelto, 2),
        ])->values()->all();

        $efectivo = $filas->where('metodo', MetodoPago::Efectivo->value);
        $efectivoCordobas = (float) $efectivo->where('moneda', 'NIO')->sum('total');
        $dolares = (float) $efectivo->where('moneda', 'USD')->sum('recibido');
        $vueltoDolares = (float) $efectivo->where('moneda', 'USD')->sum('vuelto');

        $salidas = DB::table('caja_salidas')->where('turno_id', $turno->id)->where('anulado', 0)
            ->groupBy('moneda')->selectRaw('moneda, SUM(monto) AS total')->pluck('total', 'moneda');
        $salidas = ['NIO' => round((float) ($salidas['NIO'] ?? 0), 2), 'USD' => round((float) ($salidas['USD'] ?? 0), 2)];

        $fondo = $this->totalConteo($turno, 'apertura');

        return [
            'fondo' => $fondo,
            'metodos' => $metodos,
            'recibos' => (int) $filas->sum('recibos'),
            'total' => round((float) $filas->sum('total'), 2),
            'anulados' => DB::table('pagos')->where('turno_id', $turno->id)->where('anulado', 1)->count(),
            'efectivo_cordobas' => round($efectivoCordobas, 2),
            'dolares_recibidos' => round($dolares, 2),
            'vuelto_dolares' => round($vueltoDolares, 2),
            'salidas' => $salidas,
            'esperado' => [
                'NIO' => round($fondo['NIO'] + $efectivoCordobas - $vueltoDolares - $salidas['NIO'], 2),
                'USD' => round($fondo['USD'] + $dolares - $salidas['USD'], 2),
            ],
        ];
    }

    /**
     * Diferencia de un cierre: contado − esperado (negativo = faltante). Null si sigue abierta.
     *
     * @return array{NIO: float, USD: float}|null
     */
    public function diferencia(TurnoCaja $turno): ?array
    {
        if ($turno->abierto()) {
            return null;
        }
        $contado = $this->totalConteo($turno, 'cierre');

        return [
            'NIO' => round($contado['NIO'] - (float) $turno->esperado_cordobas, 2),
            'USD' => round($contado['USD'] - (float) $turno->esperado_dolares, 2),
        ];
    }

    /** '0.50' | 0.5 → '0.5'; '100.00' → '100' (clave estable de una denominación). */
    public static function clave(string|float|int $denominacion): string
    {
        return rtrim(rtrim(number_format((float) $denominacion, 2, '.', ''), '0'), '.');
    }

    private function bloquearAbierta(TurnoCaja $turno, Usuario $quien): TurnoCaja
    {
        $t = TurnoCaja::query()->whereKey($turno->id)->lockForUpdate()->firstOrFail();
        if (! $t->abierto()) {
            throw ValidationException::withMessages(['caja' => 'Esta caja ya está cerrada.']);
        }
        if (! self::puedeManejar($quien, $t)) {
            throw ValidationException::withMessages(['caja' => 'Solo la dueña de la caja o un administrador puede hacer esto.']);
        }

        return $t;
    }

    /** Guarda las cantidades de las denominaciones configuradas (las vacías o en 0 no se guardan). */
    private function guardarConteo(TurnoCaja $turno, string $momento, array $conteo): void
    {
        foreach (config('caja.denominaciones') as $moneda => $denominaciones) {
            foreach ($denominaciones as $d) {
                $cantidad = (int) ($conteo[$moneda][self::clave($d)] ?? 0);
                if ($cantidad > 0) {
                    DB::table('turno_conteos')->insert([
                        'turno_id' => $turno->id,
                        'momento' => $momento,
                        'moneda' => $moneda,
                        'denominacion' => number_format($d, 2, '.', ''),
                        'cantidad' => $cantidad,
                    ]);
                }
            }
        }
    }
}
