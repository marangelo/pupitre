@php
    $C = \App\Enums\Moneda::Cordobas;
    $U = \App\Enums\Moneda::Dolares;
    $esperado = $turno->abierto() ? $resumen['esperado'] : ['NIO' => (float) $turno->esperado_cordobas, 'USD' => (float) $turno->esperado_dolares];
    $puedeSalidas = $turno->abierto();
    $monedas = ['NIO' => $C, 'USD' => $U];
@endphp
<x-layouts.app :title="'Caja de '.$turno->usuario->nombre" :sub="$turno->abierto_en->format('d/m/Y h:i a').($turno->cerrado_en ? ' a '.$turno->cerrado_en->format(($turno->cerrado_en->isSameDay($turno->abierto_en) ? '' : 'd/m/Y ').'h:i a') : ' · abierta')" section="caja">
    <x-slot:actions>
        <button type="button" class="btn btn-line" data-cobros-imprimir>Imprimir</button>
        @if ($turno->abierto())
            <a href="{{ route('caja.cierre', $turno) }}" class="btn btn-solid">Cerrar caja</a>
        @elseif ($admin && ! $turno->revisado_en)
            <button type="button" class="btn btn-solid pressable" data-modal-abrir="caja-revisar">Marcar revisado</button>
        @endif
    </x-slot:actions>

    <a href="{{ route('caja.historial') }}" class="cobros-volver no-print">← Cierres de caja</a>

    @foreach (['caja', 'nota_revision'] as $k)
        @error($k)<div class="alerta mb-4" role="alert">{{ $message }}</div>@enderror
    @endforeach

    <section class="card card-pad mb-4" aria-label="Datos del turno">
        <dl class="caja-datos">
            <div><dt>Estado</dt><dd>
                @if ($turno->abierto())<span class="tag tag-info">Abierta</span>
                @elseif ($turno->revisado_en)<span class="tag tag-ok">Revisada</span>
                @else<span class="tag tag-warn">Por revisar</span>@endif
            </dd></div>
            <div><dt>Abrió</dt><dd>{{ $turno->abridor->nombre }} · {{ $turno->abierto_en->format('d/m/Y h:i a') }}</dd></div>
            <div><dt>Tipo de cambio</dt><dd class="tabular">C${{ number_format((float) $turno->tipo_cambio, 4) }} por US$1</dd></div>
            @if ($turno->cerrado_en)
                <div><dt>Cerró</dt><dd>{{ $turno->cerrador->nombre }} · {{ $turno->cerrado_en->format('d/m/Y h:i a') }}</dd></div>
            @endif
            @if ($turno->revisado_en)
                <div><dt>Revisó</dt><dd>{{ $turno->revisor->nombre }} · {{ $turno->revisado_en->format('d/m/Y h:i a') }}@if ($turno->nota_revision) — {{ $turno->nota_revision }}@endif</dd></div>
            @endif
        </dl>
        @if ($turno->observaciones)
            <p class="caja-obs whitespace-pre-line"><strong>Nota de la cajera:</strong> {{ $turno->observaciones }}</p>
        @endif
    </section>

    {{-- Cuadre del efectivo por moneda. --}}
    <section class="card mb-4" aria-labelledby="t-cuadre">
        <header class="cobros-card-head"><h2 id="t-cuadre" class="cobros-h2">Cuadre del efectivo</h2></header>
        <div class="tbl-box">
            <table class="tbl caja-cuadre">
                <thead><tr><th scope="col"></th><th scope="col" class="th-num">Córdobas</th><th scope="col" class="th-num">Dólares</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Fondo inicial</th><td class="td-num">{{ $C->formato($resumen['fondo']['NIO']) }}</td><td class="td-num">{{ $U->formato($resumen['fondo']['USD']) }}</td></tr>
                    <tr><th scope="row">Cobrado en efectivo</th><td class="td-num">+{{ $C->formato($resumen['efectivo_cordobas']) }}</td><td class="td-num">+{{ $U->formato($resumen['dolares_recibidos']) }}</td></tr>
                    <tr><th scope="row">Vuelto de pagos en dólares</th><td class="td-num">−{{ $C->formato($resumen['vuelto_dolares']) }}</td><td class="td-num">—</td></tr>
                    <tr><th scope="row">Salidas</th><td class="td-num">−{{ $C->formato($resumen['salidas']['NIO']) }}</td><td class="td-num">−{{ $U->formato($resumen['salidas']['USD']) }}</td></tr>
                    <tr class="caja-cuadre-total"><th scope="row">Debería haber{{ $turno->abierto() ? '' : ' (al cerrar)' }}</th><td class="td-num">{{ $C->formato($esperado['NIO']) }}</td><td class="td-num">{{ $U->formato($esperado['USD']) }}</td></tr>
                    @if ($contado)
                        <tr><th scope="row">Contado</th><td class="td-num">{{ $C->formato($contado['NIO']) }}</td><td class="td-num">{{ $U->formato($contado['USD']) }}</td></tr>
                        <tr class="caja-cuadre-total">
                            <th scope="row">Diferencia</th>
                            @foreach ($monedas as $k => $m)
                                <td class="td-num">
                                    @if ($diferencia[$k] == 0)<span class="tag tag-ok">Cuadra</span>
                                    @elseif ($diferencia[$k] < 0)<span class="tag tag-bad">Faltan {{ $m->formato(abs($diferencia[$k])) }}</span>
                                    @else<span class="tag tag-warn">Sobran {{ $m->formato($diferencia[$k]) }}</span>@endif
                                </td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if (! $turno->abierto() && $resumen['esperado'] != $esperado)
            <p class="field-hint px-4 pb-3">Después del cierre se anuló algún recibo o salida: hoy el sistema calcularía {{ $C->formato($resumen['esperado']['NIO']) }} y {{ $U->formato($resumen['esperado']['USD']) }}. El cierre conserva lo que se esperaba al cerrar.</p>
        @endif
    </section>

    {{-- Conteo por billetes y monedas. --}}
    <section class="card mb-4" aria-labelledby="t-conteos">
        <header class="cobros-card-head"><h2 id="t-conteos" class="cobros-h2">Billetes y monedas</h2></header>
        <div class="caja-conteos-tablas">
            @foreach ($monedas as $k => $m)
                @php($filas = collect($denominaciones[$k])->filter(fn ($d) => ($conteoApertura[$k][\App\Servicios\Cobros\Caja::clave($d)] ?? 0) || ($conteoCierre[$k][\App\Servicios\Cobros\Caja::clave($d)] ?? 0)))
                <div class="tbl-box">
                    <table class="tbl">
                        <caption class="caja-caption">{{ $m->etiqueta() }}</caption>
                        <thead><tr><th scope="col">Denominación</th><th scope="col" class="th-num">Al abrir</th><th scope="col" class="th-num">Al cerrar</th></tr></thead>
                        <tbody>
                            @forelse ($filas as $d)
                                @php($ck = \App\Servicios\Cobros\Caja::clave($d))
                                <tr>
                                    <td>{{ $d < 1 ? number_format($d * 100).' ¢' : $m->simbolo().number_format($d) }}</td>
                                    <td class="td-num">{{ $conteoApertura[$k][$ck] ?? 0 }}</td>
                                    <td class="td-num">{{ $turno->abierto() ? '—' : ($conteoCierre[$k][$ck] ?? 0) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="td-sub">Sin {{ mb_strtolower($m->etiqueta()) }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </section>

    @include('cobros.caja._movimientos')

    @if ($admin && ! $turno->abierto() && ! $turno->revisado_en)
        <x-modal id="caja-revisar" titulo="Marcar cierre como revisado" :sub="$diferencia && ($diferencia['NIO'] != 0 || $diferencia['USD'] != 0) ? 'Diferencia: '.\App\Http\Controllers\Cobros\CajaController::textoDiferencia($diferencia).'.' : 'El efectivo cuadra.'">
            <form method="POST" action="{{ route('caja.revisar', $turno) }}" class="grid gap-4" novalidate>
                @csrf
                <x-campo.area name="nota_revision" label="Nota (opcional)" rows="2" maxlength="255" placeholder="Ej.: faltante repuesto por la cajera; se depositó al día siguiente" />
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                    <button type="submit" class="btn btn-solid pressable">Marcar revisado</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
