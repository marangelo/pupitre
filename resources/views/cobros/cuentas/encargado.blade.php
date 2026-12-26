<x-layouts.app :title="$encargado->nombres.' '.$encargado->apellidos" :sub="'Estado de cuenta de la familia'.($periodo ? ' · '.$periodo->nombre : '')" section="cuentas">
    <x-slot:actions>
        <a href="{{ route('pagos.create', ['encargado' => $encargado->id]) }}" class="btn btn-solid">Registrar pago</a>
    </x-slot:actions>

    <a href="{{ route('cuentas.index', $periodo ? ['periodo' => $periodo->id] : []) }}" class="cobros-volver no-print">← Volver a estado de cuenta</a>

    @include('cobros._avisos')

    <div class="cobros-barra">
        @include('cobros._periodo', ['action' => route('cuentas.encargado', $encargado)])
    </div>

    @include('cobros.cuentas._totales')

    @forelse ($hijos as $h)
        <section class="card mt-4" aria-labelledby="t-hijo-{{ $h->alumno_id }}">
            <header class="cobros-card-head">
                <div class="min-w-0">
                    <h2 id="t-hijo-{{ $h->alumno_id }}" class="cobros-h2">
                        <a href="{{ route('cuentas.alumno', ['alumno' => $h->alumno_id, 'matricula' => $h->matricula_id]) }}" class="hover:text-azul">{{ $h->nombres }} {{ $h->apellidos }}</a>
                    </h2>
                    <p class="field-hint">{{ $h->codigo }} · {{ $h->parentesco }}@if ($h->matricula_id) · {{ $h->grado }} {{ $h->seccion }}@endif</p>
                </div>
                @if ($h->matricula_id)
                    <form method="POST" action="{{ route('cuentas.generar', $h->matricula_id) }}" class="no-print">
                        @csrf
                        <button type="submit" class="btn btn-line btn-sm">Generar cargos</button>
                    </form>
                @endif
            </header>
            @if (! $h->matricula_id)
                <div class="empty"><strong>Sin matrícula en {{ $periodo?->nombre }}</strong></div>
            @elseif (($cargos[$h->matricula_id] ?? collect())->isEmpty())
                <div class="empty"><strong>Aún no hay cargos</strong>Usa «Generar cargos» para crearlos con las tarifas del año.</div>
            @else
                @include('cobros.cuentas._cargos', ['cargos' => $cargos[$h->matricula_id]])
            @endif
        </section>
    @empty
        <div class="card mt-4"><div class="empty"><strong>Sin alumnos vinculados</strong>Este encargado no tiene alumnos.</div></div>
    @endforelse
</x-layouts.app>
