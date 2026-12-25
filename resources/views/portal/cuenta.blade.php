{{--
    Estado de cuenta para la familia: cargos con saldo (vencidos destacados) y recibos recientes.
    Sin datos internos (quién registró el pago). No hay pagos en línea: se paga en caja.
--}}
@php
    $sub = $elegida
        ? trim($hijo->nombres.' '.$hijo->apellidos).' · Año '.$elegida->periodo
        : 'Toda la familia';
    $vencidos = $cargos->where('vencido', 1)->count();
@endphp
<x-layouts.app title="Estado de cuenta" :sub="$sub" section="portal">
    <x-slot:actions>
        <a href="{{ route('portal.index', $hijo ? ['hijo' => $hijo->id] : []) }}" class="btn btn-line pressable">← Mis hijos</a>
    </x-slot:actions>

    @if ($hijos->isEmpty())
        @include('portal._sin-hijos')
    @else
        @if ($hijos->count() > 1 || $elegida)
            <nav class="portal-anios" aria-label="Ver la cuenta de">
                <a href="{{ route('portal.cuenta') }}" class="chip pressable {{ $elegida ? '' : 'on' }}" @unless ($elegida) aria-current="page" @endunless>Toda la familia</a>
                @foreach ($hijos as $h)
                    @php $p = $principales[$h->id]; @endphp
                    @if ($p)
                        @php $activo = $elegida && $elegida->id === $p->id; @endphp
                        <a href="{{ route('portal.cuenta', $p->id) }}" class="chip pressable {{ $activo ? 'on' : '' }}" @if ($activo) aria-current="page" @endif>{{ $h->nombres }}</a>
                    @endif
                @endforeach
            </nav>
        @endif

        <x-supuesto class="mb-4">el colegio aún no decide si las familias verán pagos y saldos en línea. Por ahora se muestran para que estés al tanto.</x-supuesto>

        <div class="kpis portal-kpis">
            <div class="kpi">
                <p class="kpi-label">Saldo pendiente</p>
                <p class="kpi-value">{{ dinero(max(0, $totales['saldo'])) }}</p>
                <p class="kpi-sub">{{ $cargos->count() }} {{ $cargos->count() === 1 ? 'cargo por pagar' : 'cargos por pagar' }}</p>
            </div>
            <div @class(['kpi', 'portal-kpi-vencido' => $totales['vencido'] > 0])>
                <p class="kpi-label">Vencido</p>
                <p class="kpi-value">{{ dinero(max(0, $totales['vencido'])) }}</p>
                <p class="kpi-sub">{{ $vencidos ? ($vencidos === 1 ? '1 cargo pasó su fecha' : $vencidos.' cargos pasaron su fecha') : 'Nada vencido' }}</p>
            </div>
            <div class="kpi">
                <p class="kpi-label">Pagado</p>
                <p class="kpi-value">{{ dinero($totales['pagado']) }}</p>
                <p class="kpi-sub">Suma de los recibos aplicados</p>
            </div>
        </div>

        <div class="alerta portal-caja" role="note">
            Por ahora no hay pagos en línea: los pagos se hacen en la caja del colegio. Conserva tu recibo.
        </div>

        <section class="card mt-4" aria-labelledby="t-cargos">
            <header class="portal-card-head"><h2 id="t-cargos" class="portal-h2 !m-0">Por pagar</h2></header>
            @if ($cargos->isEmpty())
                <div class="empty">
                    <strong>No hay cargos pendientes</strong>
                    Todo está al día. ¡Gracias!
                </div>
            @else
                <ul class="portal-lista">
                    @foreach ($cargos as $c)
                        <li @class(['portal-cargo', 'portal-cargo-vencido' => $c->vencido])>
                            <div class="min-w-0">
                                <p class="portal-cargo-titulo">{{ $c->descripcion ?: $c->concepto }}</p>
                                <p class="portal-cargo-sub">
                                    @unless ($elegida){{ $c->alumno }} · @endunless{{ $c->periodo }} ·
                                    Vence {{ \Illuminate\Support\Carbon::parse($c->fecha_vencimiento)->format('d/m/Y') }}
                                    @if ((float) $c->pagado > 0) · abonado {{ dinero($c->pagado) }}@endif
                                </p>
                            </div>
                            <div class="portal-cargo-monto">
                                <span class="num">{{ dinero($c->saldo) }}</span>
                                @if ($c->vencido)
                                    <span class="tag tag-bad">Vencido</span>
                                @else
                                    <span class="tag tag-info">Pendiente</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card mt-4" aria-labelledby="t-recibos">
            <header class="portal-card-head"><h2 id="t-recibos" class="portal-h2 !m-0">Recibos recientes</h2></header>
            @if ($recibos->isEmpty())
                <div class="empty"><strong>Aún no hay recibos</strong>Aquí verás los pagos hechos en caja.</div>
            @else
                <ul class="portal-lista">
                    @foreach ($recibos as $p)
                        <li class="portal-cargo">
                            <div class="min-w-0">
                                <p class="portal-cargo-titulo">Recibo <span class="num">{{ $p->numero_recibo }}</span></p>
                                <p class="portal-cargo-sub">{{ $p->fecha_pago->format('d/m/Y') }} · {{ $p->metodo->etiqueta() }}</p>
                            </div>
                            <div class="portal-cargo-monto"><span class="num">{{ dinero($p->aplicado) }}</span></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</x-layouts.app>
