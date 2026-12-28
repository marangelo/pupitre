<?php

namespace App\Http\Controllers\Cobros;

use App\Enums\Moneda;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\CajaSalida;
use App\Models\Pago;
use App\Models\TurnoCaja;
use App\Models\Usuario;
use App\Servicios\Cobros\Caja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Caja (administrador y caja): abrir con el fondo contado, registrar salidas, cerrar con el conteo
 * final y ver el reporte. Cada cajera ve su caja; el administrador ve todas, puede abrir la de otra
 * persona y revisa los cierres. Reglas y cálculos: App\Servicios\Cobros\Caja.
 */
class CajaController extends Controller
{
    public function __construct(private readonly Caja $caja) {}

    /** Mi caja: el formulario para abrirla o, si está abierta, lo que se ha movido. */
    public function index(Request $request)
    {
        $yo = $request->user();
        $turno = $this->caja->abiertaDe($yo);
        $admin = $yo->tieneRol(Rol::Administrador);

        $datos = [
            'turno' => $turno,
            'admin' => $admin,
            'denominaciones' => config('caja.denominaciones'),
            // Otras cajas abiertas (solo el administrador las ve).
            'otras' => $admin ? TurnoCaja::query()->abiertos()->where('usuario_id', '!=', $yo->id)->with('usuario:id,nombre')->orderBy('abierto_en')->get() : collect(),
            'pendientes' => $admin ? TurnoCaja::query()->whereNotNull('cerrado_en')->whereNull('revisado_en')->count() : 0,
        ];

        if ($turno) {
            return view('cobros.caja.index', $datos + $this->detalle($turno));
        }

        return view('cobros.caja.index', $datos + [
            'cajeras' => $admin ? $this->cajerasSinCaja() : collect(),
            'tipoCambio' => TurnoCaja::query()->latest('abierto_en')->value('tipo_cambio') ?? config('caja.tipo_cambio_inicial'),
        ]);
    }

    public function abrir(Request $request)
    {
        $yo = $request->user();
        $datos = $request->validate([
            'usuario_id' => ['nullable', 'integer', Rule::exists('usuarios', 'id')],
            'tipo_cambio' => ['required', 'numeric', 'gt:0', 'max:999999', 'decimal:0,4'],
            'conteo' => ['nullable', 'array'],
            'conteo.*.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], self::mensajes());

        $cajera = ! empty($datos['usuario_id']) ? Usuario::findOrFail($datos['usuario_id']) : $yo;
        $turno = $this->caja->abrir($cajera, $yo, $datos['tipo_cambio'], $datos['conteo'] ?? []);
        $fondo = $this->caja->totalConteo($turno, 'apertura');

        $mensaje = ($cajera->is($yo) ? 'Caja abierta' : "Se abrió la caja de {$cajera->nombre}").' con '.Moneda::Cordobas->formato($fondo['NIO']).' y '.Moneda::Dolares->formato($fondo['USD']).'.';

        return redirect()->route($cajera->is($yo) ? 'caja.index' : 'caja.show', $cajera->is($yo) ? [] : $turno)->with('ok', $mensaje);
    }

    public function salida(Request $request, TurnoCaja $turno)
    {
        $datos = $request->validateWithBag('salida', [
            'moneda' => ['required', Rule::enum(Moneda::class)],
            'monto' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'motivo' => ['required', 'string', 'max:150'],
        ], self::mensajes());

        try {
            $this->caja->registrarSalida($turno, $request->user(), Moneda::from($datos['moneda']), $datos['monto'], $datos['motivo']);
        } catch (ValidationException $e) {
            throw $e->errorBag('salida'); // la ventana de la salida se reabre con el mensaje
        }

        return back()->with('ok', 'Se registró la salida de '.Moneda::from($datos['moneda'])->formato($datos['monto']).'.');
    }

    public function anularSalida(Request $request, CajaSalida $salida)
    {
        $this->caja->anularSalida($salida, $request->user());

        return back()->with('ok', 'Se anuló la salida: el efectivo vuelve a contar en la caja.');
    }

    /** Formulario de cierre: conteo final contra lo que debería haber. */
    public function cierre(Request $request, TurnoCaja $turno)
    {
        $this->autorizar($request, $turno);
        if (! $turno->abierto()) {
            return redirect()->route('caja.show', $turno);
        }

        return view('cobros.caja.cierre', ['turno' => $turno, 'denominaciones' => config('caja.denominaciones')] + $this->detalle($turno));
    }

    public function cerrar(Request $request, TurnoCaja $turno)
    {
        $this->autorizar($request, $turno);
        $datos = $request->validate([
            'conteo' => ['nullable', 'array'],
            'conteo.*.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], self::mensajes());

        $this->caja->cerrar($turno, $request->user(), $datos['conteo'] ?? [], $datos['observaciones'] ?? null);
        $dif = $this->caja->diferencia($turno->refresh());

        $texto = $dif['NIO'] == 0 && $dif['USD'] == 0 ? 'Caja cerrada: cuadra exacto.'
            : 'Caja cerrada con diferencia: '.self::textoDiferencia($dif).'.';

        return redirect()->route('caja.show', $turno)->with('ok', $texto);
    }

    /** Reporte de un turno (imprimible). */
    public function show(Request $request, TurnoCaja $turno)
    {
        $this->autorizar($request, $turno);
        $turno->load(['usuario:id,nombre', 'abridor:id,nombre', 'cerrador:id,nombre', 'revisor:id,nombre']);

        return view('cobros.caja.show', [
            'turno' => $turno,
            'admin' => $request->user()->tieneRol(Rol::Administrador),
            'denominaciones' => config('caja.denominaciones'),
            'contado' => $turno->abierto() ? null : $this->caja->totalConteo($turno, 'cierre'),
            'diferencia' => $this->caja->diferencia($turno),
            'conteoApertura' => $this->caja->conteo($turno, 'apertura'),
            'conteoCierre' => $this->caja->conteo($turno, 'cierre'),
        ] + $this->detalle($turno));
    }

    public function revisar(Request $request, TurnoCaja $turno)
    {
        $datos = $request->validate(['nota_revision' => ['nullable', 'string', 'max:255']]);
        $this->caja->revisar($turno, $request->user(), $datos['nota_revision'] ?? null);

        return back()->with('ok', 'Cierre marcado como revisado.');
    }

    /** Cierres de caja: la cajera ve los suyos; el administrador, todos. */
    public function historial(Request $request)
    {
        $yo = $request->user();
        $admin = $yo->tieneRol(Rol::Administrador);
        $filtro = in_array($request->query('f'), ['abiertas', 'por_revisar', 'revisadas'], true) ? $request->query('f') : 'todas';

        $contado = fn (string $moneda) => DB::table('turno_conteos')->whereColumn('turno_id', 'turnos_caja.id')
            ->where('momento', 'cierre')->where('moneda', $moneda)->selectRaw('COALESCE(SUM(denominacion * cantidad), 0)');
        $totales = DB::table('pagos as p')->join('pago_detalles as pd', 'pd.pago_id', '=', 'p.id')
            ->whereColumn('p.turno_id', 'turnos_caja.id')->where('p.anulado', 0);

        $turnos = TurnoCaja::query()
            ->when(! $admin, fn (Builder $q) => $q->where('usuario_id', $yo->id))
            ->when($filtro === 'abiertas', fn (Builder $q) => $q->whereNull('cerrado_en'))
            ->when($filtro === 'por_revisar', fn (Builder $q) => $q->whereNotNull('cerrado_en')->whereNull('revisado_en'))
            ->when($filtro === 'revisadas', fn (Builder $q) => $q->whereNotNull('revisado_en'))
            ->with('usuario:id,nombre')
            ->select('turnos_caja.*')
            ->selectSub($contado('NIO'), 'contado_cordobas')
            ->selectSub($contado('USD'), 'contado_dolares')
            ->selectSub((clone $totales)->selectRaw('COUNT(DISTINCT p.id)'), 'recibos')
            ->selectSub((clone $totales)->selectRaw('COALESCE(SUM(pd.monto_aplicado), 0)'), 'total')
            ->orderByDesc('abierto_en')
            ->paginate(25)->withQueryString();

        return view('cobros.caja.historial', ['turnos' => $turnos, 'admin' => $admin, 'filtro' => $filtro]);
    }

    /** Resumen y movimientos de un turno. */
    private function detalle(TurnoCaja $turno): array
    {
        return [
            'resumen' => $this->caja->resumen($turno),
            'recibos' => Pago::query()->where('turno_id', $turno->id)
                ->with('encargado:id,nombres,apellidos')
                ->withSum('detalles as total', 'monto_aplicado')
                ->orderByDesc('id')
                ->get(['id', 'numero_recibo', 'encargado_id', 'fecha_pago', 'metodo', 'moneda', 'monto_recibido', 'vuelto', 'anulado', 'turno_id']),
            'salidas' => $turno->salidas()->with('registrador:id,nombre')->orderByDesc('id')->get(),
        ];
    }

    /** Personas que cobran (caja o administrador), activas y sin caja abierta. */
    private function cajerasSinCaja()
    {
        return Usuario::query()->where('activo', true)
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('rol', [Rol::Caja->value, Rol::Administrador->value]))
            ->whereDoesntHave('turnos', fn (Builder $q) => $q->whereNull('cerrado_en'))
            ->orderBy('nombre')->get(['id', 'nombre']);
    }

    private function autorizar(Request $request, TurnoCaja $turno): void
    {
        abort_unless(Caja::puedeManejar($request->user(), $turno), 403);
    }

    /** «faltan C$50.00 · sobran US$5.00» */
    public static function textoDiferencia(array $dif): string
    {
        $partes = [];
        foreach (['NIO' => Moneda::Cordobas, 'USD' => Moneda::Dolares] as $k => $m) {
            if ($dif[$k] < 0) {
                $partes[] = 'faltan '.$m->formato(abs($dif[$k]));
            } elseif ($dif[$k] > 0) {
                $partes[] = 'sobran '.$m->formato($dif[$k]);
            }
        }

        return $partes ? implode(' · ', $partes) : 'cuadra exacto';
    }

    private static function mensajes(): array
    {
        return [
            'tipo_cambio.required' => 'Escribe el tipo de cambio del día.',
            'tipo_cambio.numeric' => 'Escribe un número, por ejemplo 36.6243.',
            'tipo_cambio.gt' => 'El tipo de cambio debe ser mayor que cero.',
            'tipo_cambio.decimal' => 'Usa como máximo 4 decimales.',
            'conteo.*.*.integer' => 'Escribe cantidades enteras.',
            'conteo.*.*.min' => 'Las cantidades no pueden ser negativas.',
            'monto.required' => 'Escribe el monto.',
            'monto.numeric' => 'Escribe un monto válido.',
            'monto.gt' => 'El monto debe ser mayor que cero.',
            'monto.decimal' => 'Usa como máximo 2 decimales.',
            'motivo.required' => 'Escribe el motivo de la salida.',
            'motivo.max' => 'El motivo admite hasta 150 caracteres.',
        ];
    }
}
