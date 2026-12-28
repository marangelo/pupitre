@php
    $C = \App\Enums\Moneda::Cordobas;
    $U = \App\Enums\Moneda::Dolares;
@endphp
<x-layouts.app title="Caja" :sub="$turno ? 'Abierta desde '.$turno->abierto_en->format('d/m/Y h:i a').' · tipo de cambio C$'.number_format((float) $turno->tipo_cambio, 4) : 'Abre la caja contando el efectivo con que empiezas'" section="caja">
    <x-slot:actions>
        <a href="{{ route('caja.historial', $admin && $pendientes ? ['f' => 'por_revisar'] : []) }}" class="btn btn-line">
            Cierres anteriores
            @if ($admin && $pendientes)<span class="tag tag-warn ml-1">{{ $pendientes }} por revisar</span>@endif
        </a>
        @if ($turno)
            <a href="{{ route('pagos.create') }}" class="btn btn-line" data-modal-abrir="pago-buscar">Registrar pago</a>
            <a href="{{ route('caja.cierre', $turno) }}" class="btn btn-solid">Cerrar caja</a>
        @endif
    </x-slot:actions>

    @foreach (['caja', 'usuario_id'] as $k)
        @error($k)<div class="alerta mb-4" role="alert">{{ $message }}</div>@enderror
    @endforeach

    @if ($admin && $otras->isNotEmpty())
        <div class="caja-otras mb-4" role="status">
            <strong>Otras cajas abiertas:</strong>
            @foreach ($otras as $o)
                <a href="{{ route('caja.show', $o) }}" class="text-azul font-semibold">{{ $o->usuario->nombre }}</a>
                <span class="td-sub">desde {{ $o->abierto_en->format('d/m h:i a') }}</span>@if (! $loop->last) · @endif
            @endforeach
        </div>
    @endif

    @if ($turno)
        <div class="kpis mb-4">
            <div class="kpi">
                <p class="kpi-label">Fondo inicial</p>
                <p class="kpi-value">{{ $C->formato($resumen['fondo']['NIO']) }}</p>
                <p class="kpi-sub">y {{ $U->formato($resumen['fondo']['USD']) }}</p>
            </div>
            <div class="kpi">
                <p class="kpi-label">Cobrado</p>
                <p class="kpi-value">{{ dinero($resumen['total']) }}</p>
                <p class="kpi-sub">{{ $resumen['recibos'] }} {{ $resumen['recibos'] === 1 ? 'recibo' : 'recibos' }}, todos los métodos</p>
            </div>
            <div class="kpi caja-kpi-efectivo">
                <p class="kpi-label">Efectivo en caja · C$</p>
                <p class="kpi-value">{{ $C->formato($resumen['esperado']['NIO']) }}</p>
                <p class="kpi-sub">fondo + efectivo − vueltos − salidas</p>
            </div>
            <div class="kpi caja-kpi-efectivo">
                <p class="kpi-label">Efectivo en caja · US$</p>
                <p class="kpi-value">{{ $U->formato($resumen['esperado']['USD']) }}</p>
                <p class="kpi-sub">fondo + dólares recibidos − salidas</p>
            </div>
        </div>

        @include('cobros.caja._movimientos', ['puedeSalidas' => true])
    @else
        <form method="POST" action="{{ route('caja.abrir') }}" class="grid gap-4" novalidate data-caja-abrir>
            @csrf
            <section class="card card-pad" aria-labelledby="t-abrir">
                <h2 id="t-abrir" class="cobros-h2 mb-1">Abrir caja</h2>
                <p class="field-hint mb-4">Sin caja abierta no se pueden registrar pagos. El tipo de cambio queda fijo hasta cerrar: los pagos en dólares se convierten con él y el vuelto se da en córdobas.</p>
                <div class="form-grid-2">
                    @if ($admin && $cajeras->count() > 1)
                        <x-campo.seleccion name="usuario_id" label="¿De quién es la caja?" :opciones="$cajeras->mapWithKeys(fn ($u) => [$u->id => $u->id === auth()->id() ? $u->nombre.' (yo)' : $u->nombre])->all()"
                                           :value="auth()->id()" hint="Como administrador puedes abrirla por la cajera." />
                    @endif
                    <x-campo.texto name="tipo_cambio" label="Tipo de cambio del día (C$ por US$1)" :value="number_format((float) $tipoCambio, 4, '.', '')" inputmode="decimal" autocomplete="off" required
                                   hint="Propuesto: el de la última caja." />
                </div>
            </section>

            <section class="card card-pad" aria-labelledby="t-fondo">
                <h2 id="t-fondo" class="cobros-h2 mb-1">Fondo: ¿con cuánto empiezas?</h2>
                <p class="field-hint mb-4">Cuenta los billetes y monedas del cajón. Deja en blanco lo que no tengas.</p>
                @include('cobros.caja._conteo', ['tipoCambio' => $tipoCambio])
                <x-form-acciones guardar="Abrir caja" :cancelar="route('pagos.index')" />
            </section>
        </form>
    @endif

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
