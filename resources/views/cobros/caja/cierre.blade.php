@php($C = \App\Enums\Moneda::Cordobas)
@php($U = \App\Enums\Moneda::Dolares)
<x-layouts.app title="Cerrar caja" :sub="'Caja de '.$turno->usuario->nombre.' · abierta el '.$turno->abierto_en->format('d/m/Y h:i a')" section="caja">
    <a href="{{ $turno->usuario_id === auth()->id() ? route('caja.index') : route('caja.show', $turno) }}" class="cobros-volver">← Volver a la caja</a>

    @error('caja')<div class="alerta mb-4" role="alert">{{ $message }}</div>@enderror

    <form method="POST" action="{{ route('caja.cerrar', $turno) }}" class="grid gap-4" novalidate data-caja-cerrar>
        @csrf
        <section class="card card-pad" aria-labelledby="t-contar">
            <h2 id="t-contar" class="cobros-h2 mb-1">Cuenta el efectivo</h2>
            <p class="field-hint mb-4">
                Cuenta lo que hay en el cajón, sin mirar el sistema. Debería haber {{ $C->formato($resumen['esperado']['NIO']) }} y {{ $U->formato($resumen['esperado']['USD']) }}:
                fondo, más {{ $C->formato($resumen['efectivo_cordobas']) }} en efectivo y {{ $U->formato($resumen['dolares_recibidos']) }} recibidos,
                menos {{ $C->formato($resumen['vuelto_dolares']) }} de vuelto de pagos en dólares y las salidas.
                Transferencias, depósitos y tarjetas no se cuentan.
            </p>
            @include('cobros.caja._conteo', ['esperado' => $resumen['esperado'], 'tipoCambio' => $turno->tipo_cambio])
        </section>

        <section class="card card-pad">
            <x-campo.area name="observaciones" label="Observaciones del cierre" rows="2" hint="Si no cuadra, explica qué pasó. El administrador revisa el cierre." />
            <x-form-acciones guardar="Cerrar caja" :cancelar="$turno->usuario_id === auth()->id() ? route('caja.index') : route('caja.show', $turno)" />
            <p class="field-hint mt-2">Después de cerrar ya no se registran pagos ni salidas en esta caja.</p>
        </section>
    </form>
</x-layouts.app>
