<x-layouts.app title="Registrar pago" sub="¿Quién paga? Busca al alumno o al encargado" section="pagos">
    <a href="{{ route('pagos.index') }}" class="cobros-volver no-print">← Volver a pagos</a>

    <div class="card card-pad">
        <form method="GET" action="{{ route('pagos.create') }}" role="search" class="cobros-fila-form">
            <x-campo.texto name="q" label="Alumno, código o encargado" :value="$q" autofocus autocomplete="off" enterkeyhint="search" placeholder="Ej.: Pérez, ALU-0001, 8888-1234" />
            <button type="submit" class="btn btn-solid">Buscar</button>
        </form>
    </div>

    @if ($q !== '')
        @if ($alumnos->isEmpty() && $encargados->isEmpty())
            <div class="card mt-4"><div class="empty"><strong>Sin resultados</strong>No hay alumnos ni encargados que coincidan con “{{ $q }}”.</div></div>
        @else
            <div class="cobros-dos-col mt-4">
                <section class="card" aria-labelledby="t-alumnos">
                    <header class="cobros-card-head"><h2 id="t-alumnos" class="cobros-h2">Alumnos</h2></header>
                    @forelse ($alumnos as $a)
                        <a href="{{ route('pagos.create', ['alumno' => $a->id]) }}" class="cobros-fila-enlace pressable">
                            <span><strong>{{ $a->apellidos }}, {{ $a->nombres }}</strong><span class="td-sub">{{ $a->codigo }}@unless ($a->activo) · inactivo @endunless</span></span>
                            <span aria-hidden="true">›</span>
                        </a>
                    @empty
                        <p class="card-pad field-hint">Ningún alumno coincide.</p>
                    @endforelse
                </section>
                <section class="card" aria-labelledby="t-encargados">
                    <header class="cobros-card-head"><h2 id="t-encargados" class="cobros-h2">Encargados</h2></header>
                    @forelse ($encargados as $e)
                        <a href="{{ route('pagos.create', ['encargado' => $e->id]) }}" class="cobros-fila-enlace pressable">
                            <span><strong>{{ $e->apellidos }}, {{ $e->nombres }}</strong><span class="td-sub">{{ $e->telefono }} · {{ $e->alumnos_count }} {{ $e->alumnos_count === 1 ? 'alumno' : 'alumnos' }}</span></span>
                            <span aria-hidden="true">›</span>
                        </a>
                    @empty
                        <p class="card-pad field-hint">Ningún encargado coincide.</p>
                    @endforelse
                </section>
            </div>
        @endif
    @endif
</x-layouts.app>
