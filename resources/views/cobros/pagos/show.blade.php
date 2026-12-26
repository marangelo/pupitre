<x-layouts.app :title="'Recibo '.$pago->numero_recibo" :sub="$pago->anulado ? 'Anulado' : 'Pago del '.fecha_larga($pago->fecha_pago)" section="pagos">
    <x-slot:actions>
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
            <div><dt>Método</dt><dd>{{ $pago->metodo->etiqueta() }}@if ($pago->referencia) · {{ $pago->referencia }}@endif</dd></div>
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

    @if (! $pago->anulado && auth()->user()->tieneRol('administrador'))
        <section class="card card-pad mt-6 no-print" aria-labelledby="t-anular">
            <h2 id="t-anular" class="cobros-h2">Anular recibo</h2>
            <p class="field-hint mb-3">El recibo no se borra: queda marcado como anulado y los cargos recuperan su saldo.</p>
            <form method="POST" action="{{ route('pagos.anular', $pago) }}" class="cobros-fila-form" novalidate
                  data-swal-confirm="¿Anular el recibo {{ $pago->numero_recibo }}?" data-swal-texto="Los cargos volverán a tener saldo. No se puede deshacer." data-swal-boton="Sí, anular" data-swal-peligro>
                @csrf
                <x-campo.texto name="motivo" label="Motivo" maxlength="100" required />
                <button type="submit" class="btn btn-danger">Anular recibo</button>
            </form>
        </section>
    @endif

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
