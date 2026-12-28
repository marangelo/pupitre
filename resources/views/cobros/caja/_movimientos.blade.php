{{--
    Lo que se movió en un turno: por método y moneda, recibos y salidas.
    Variables: $turno, $resumen (Caja::resumen), $recibos, $salidas, $puedeSalidas (bool).
--}}
@php
    $C = \App\Enums\Moneda::Cordobas;
    $U = \App\Enums\Moneda::Dolares;
@endphp
<div class="caja-dos-col">
    <section class="card" aria-labelledby="t-metodos">
        <header class="cobros-card-head">
            <div>
                <h2 id="t-metodos" class="cobros-h2">Cobrado por método</h2>
                <p class="field-hint">{{ $resumen['recibos'] }} {{ $resumen['recibos'] === 1 ? 'recibo' : 'recibos' }} · {{ dinero($resumen['total']) }}@if ($resumen['anulados']) · {{ $resumen['anulados'] }} anulado(s), no cuentan @endif</p>
            </div>
        </header>
        @if ($resumen['metodos'])
            <ul class="caja-lista" role="list">
                @foreach ($resumen['metodos'] as $m)
                    <li class="caja-lista-fila">
                        <div class="min-w-0">
                            <strong class="text-ink">{{ $m['metodo']->etiqueta() }}@if ($m['moneda'] === $U) en dólares @endif</strong>
                            <span class="td-sub">
                                {{ $m['recibos'] }} {{ $m['recibos'] === 1 ? 'recibo' : 'recibos' }}
                                @if ($m['moneda'] === $U) · recibió {{ $U->formato($m['recibido']) }} · vuelto {{ $C->formato($m['vuelto']) }}
                                @elseif ($m['metodo'] !== \App\Enums\MetodoPago::Efectivo) · no entra al efectivo
                                @endif
                            </span>
                        </div>
                        <strong class="tabular">{{ dinero($m['total']) }}</strong>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="caja-vacio">Todavía no hay recibos en esta caja.</p>
        @endif
    </section>

    <section class="card" aria-labelledby="t-salidas">
        <header class="cobros-card-head">
            <div>
                <h2 id="t-salidas" class="cobros-h2">Salidas de efectivo</h2>
                <p class="field-hint">Depósitos, entregas a dirección, gastos menores</p>
            </div>
            @if ($puedeSalidas)
                <button type="button" class="btn btn-line btn-sm pressable no-print" data-modal-abrir="caja-salida">Registrar salida</button>
            @endif
        </header>
        @if ($salidas->isNotEmpty())
            <ul class="caja-lista" role="list">
                @foreach ($salidas as $s)
                    <li @class(['caja-lista-fila', 'row-off' => $s->anulado])>
                        <div class="min-w-0">
                            <strong class="text-ink">{{ $s->motivo }}</strong>
                            <span class="td-sub">{{ $s->registrado_en->format('d/m/Y h:i a') }} · {{ $s->registrador?->nombre }}@if ($s->anulado) · <span class="tag tag-neutral">Anulada</span>@endif</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <strong class="tabular">−{{ $s->moneda->formato($s->monto) }}</strong>
                            @if ($puedeSalidas && ! $s->anulado)
                                <form method="POST" action="{{ route('caja.salida.anular', $s) }}" class="no-print" data-swal-confirm="¿Anular esta salida?" data-swal-texto="«{{ $s->motivo }}»: el efectivo vuelve a contar en la caja." data-swal-boton="Sí, anular">
                                    @csrf
                                    <button type="submit" class="btn btn-line btn-sm text-danger pressable">Anular</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="caja-vacio">Sin salidas.</p>
        @endif
    </section>
</div>

<section class="card mt-4" aria-labelledby="t-recibos">
    <header class="cobros-card-head"><h2 id="t-recibos" class="cobros-h2">Recibos de esta caja</h2></header>
    @if ($recibos->isNotEmpty())
        <div class="tbl-box">
            <table class="tbl">
                <thead><tr><th scope="col">Recibo</th><th scope="col">Quién pagó</th><th scope="col">Método</th><th scope="col" class="th-num">Recibido</th><th scope="col" class="th-num">Vuelto</th><th scope="col" class="th-num">Total</th></tr></thead>
                <tbody>
                    @foreach ($recibos as $p)
                        <tr @class(['row-off' => $p->anulado])>
                            <td><a href="{{ route('pagos.show', $p) }}" class="text-azul font-semibold">{{ $p->numero_recibo }}</a>@if ($p->anulado) <span class="tag tag-neutral">Anulado</span>@endif</td>
                            <td>{{ $p->encargado ? $p->encargado->nombres.' '.$p->encargado->apellidos : 'No registrado' }}</td>
                            <td>{{ $p->metodo->etiqueta() }}@if ($p->moneda === $U) · US$@endif</td>
                            <td class="td-num">{{ $p->monto_recibido !== null ? $p->moneda->formato($p->monto_recibido) : '—' }}</td>
                            <td class="td-num">{{ (float) $p->vuelto > 0 ? $C->formato($p->vuelto) : '—' }}</td>
                            <td class="td-num">{{ dinero($p->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="caja-vacio">Sin recibos.</p>
    @endif
</section>

@if ($puedeSalidas)
    <x-modal id="caja-salida" titulo="Registrar salida de efectivo" sub="Se resta de lo que debe haber en la caja al cerrar." :abrir="$errors->salida->any()">
        <form method="POST" action="{{ route('caja.salida', $turno) }}" class="grid gap-4" novalidate>
            @csrf
            @if ($errors->salida->has('caja'))<p class="alerta" role="alert">{{ $errors->salida->first('caja') }}</p>@endif
            @php($monedaSalida = old('moneda', 'NIO'))
            <fieldset>
                <legend class="field-label">Moneda</legend>
                <div class="caja-monedas">
                    @foreach ([$C, $U] as $m)
                        <label class="precio-alcance">
                            <input type="radio" name="moneda" value="{{ $m->value }}" @checked($monedaSalida === $m->value)>
                            <strong>{{ $m->etiqueta() }}</strong>
                            <span>En caja: {{ $m->formato($resumen['esperado'][$m->value]) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="field">
                <label class="field-label" for="salida-monto">Monto</label>
                <input id="salida-monto" class="input" name="monto" value="{{ old('monto') }}" inputmode="decimal" autocomplete="off" required @if ($errors->salida->has('monto')) aria-invalid="true" @endif>
                @if ($errors->salida->has('monto'))<p class="field-error">{{ $errors->salida->first('monto') }}</p>@endif
            </div>
            <div class="field">
                <label class="field-label" for="salida-motivo">Motivo</label>
                <input id="salida-motivo" class="input" name="motivo" value="{{ old('motivo') }}" maxlength="150" autocomplete="off" required
                       placeholder="Ej.: depósito al banco, entrega a dirección, compra de tóner" @if ($errors->salida->has('motivo')) aria-invalid="true" @endif>
                @if ($errors->salida->has('motivo'))<p class="field-error">{{ $errors->salida->first('motivo') }}</p>@endif
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                <button type="submit" class="btn btn-solid pressable">Registrar salida</button>
            </div>
        </form>
    </x-modal>
@endif
