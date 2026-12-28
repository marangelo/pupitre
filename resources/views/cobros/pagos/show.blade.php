@php($puedeAnular = ! $pago->anulado && auth()->user()->tieneRol('administrador'))
<x-layouts.app :title="'Recibo '.$pago->numero_recibo" :sub="$pago->anulado ? 'Anulado' : 'Pago del '.fecha_larga($pago->fecha_pago)" section="pagos">
    <x-slot:actions>
        @if ($puedeAnular)
            <button type="button" class="btn btn-line text-danger pressable" data-modal-abrir="anular-recibo">Anular</button>
        @endif
        <button type="button" class="btn btn-line" data-cobros-imprimir>Imprimir</button>
        <a href="{{ route('pagos.create') }}" class="btn btn-solid" data-modal-abrir="pago-buscar">Registrar otro pago</a>
    </x-slot:actions>

    <a href="{{ route('pagos.index') }}" class="cobros-volver no-print">← Volver a pagos</a>

    <article class="cobros-recibo @if ($pago->anulado) is-anulado @endif" aria-label="Recibo {{ $pago->numero_recibo }}">
        <header class="cobros-recibo-head">
            <x-marca tono="claro" />
            <div class="text-right">
                <p class="cobros-recibo-titulo">Recibo de pago</p>
                <p class="cobros-recibo-numero tabular">{{ $pago->numero_recibo }}</p>
                <p class="td-sub">{{ $pago->fecha_pago->format('d/m/Y') }}</p>
            </div>
        </header>

        @if ($pago->anulado)
            <p class="cobros-recibo-sello" role="status">ANULADO</p>
        @endif

        <dl class="cobros-recibo-datos">
            <div><dt>Recibimos de</dt><dd>{{ $pago->encargado ? $pago->encargado->nombres.' '.$pago->encargado->apellidos : 'No registrado' }}</dd></div>
            <div><dt>Método</dt><dd>{{ $pago->metodo->etiqueta() }}@if ($pago->moneda === \App\Enums\Moneda::Dolares) en dólares @endif @if ($pago->referencia) · {{ $pago->referencia }}@endif</dd></div>
            @if ($pago->monto_recibido !== null)
                <div><dt>Entregó</dt><dd class="tabular">{{ $pago->moneda->formato($pago->monto_recibido) }}@if ($pago->tipo_cambio) · T/C C${{ number_format((float) $pago->tipo_cambio, 4) }}@endif</dd></div>
                <div><dt>Vuelto</dt><dd class="tabular">{{ \App\Enums\Moneda::Cordobas->formato($pago->vuelto) }}</dd></div>
            @endif
        </dl>

        <table class="cobros-recibo-tabla">
            <thead><tr><th scope="col">Concepto</th><th scope="col" class="text-right">Aplicado</th><th scope="col" class="text-right no-print-mini">Saldo</th></tr></thead>
            <tbody>
                @foreach ($pago->detalles as $d)
                    @php($al = $d->cargo->matricula->alumno)
                    <tr>
                        <td>
                            {{ $d->cargo->descripcion ?: $d->cargo->concepto->nombre }}
                            <span class="td-sub">{{ $al->nombres }} {{ $al->apellidos }} · {{ $d->cargo->matricula->seccion->grado->nombre }} {{ $d->cargo->matricula->seccion->nombre }}</span>
                        </td>
                        <td class="text-right tabular">{{ dinero($d->monto_aplicado) }}</td>
                        <td class="text-right tabular no-print-mini">{{ isset($saldos[$d->cargo_id]) ? dinero($saldos[$d->cargo_id]) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th scope="row">Total</th><td class="text-right tabular"><strong>{{ dinero($total) }}</strong></td><td class="no-print-mini"></td></tr>
            </tfoot>
        </table>

        @if ($pago->observaciones)
            <p class="cobros-recibo-obs whitespace-pre-line">{{ $pago->observaciones }}</p>
        @endif

        <footer class="cobros-recibo-pie">
            <span>Recibió: {{ $pago->registrador?->nombre }}</span>
            @if ($pago->anulado)<span>Anuló: {{ $pago->anulador?->nombre }}</span>@endif
            <span>{{ config('acm.colegio') }} · {{ config('acm.ciudad') }}</span>
        </footer>
    </article>

    {{-- Anular: botón arriba y ventana que pide el motivo. Con error de validación se reabre. --}}
    @if ($puedeAnular)
        <x-modal id="anular-recibo" :titulo="'Anular recibo '.$pago->numero_recibo" sub="El recibo no se borra: queda anulado y los cargos vuelven a tener saldo." :abrir="$errors->has('motivo')">
            <form method="POST" action="{{ route('pagos.anular', $pago) }}" class="grid gap-4" novalidate>
                @csrf
                <x-campo.area name="motivo" label="¿Por qué se anula?" maxlength="100" rows="3" required
                               placeholder="Ej.: monto equivocado, se aplicó al alumno incorrecto" hint="Queda guardado en el recibo. No se puede deshacer." />
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                    <button type="submit" class="btn btn-danger pressable">Anular recibo</button>
                </div>
            </form>
        </x-modal>
    @endif

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
