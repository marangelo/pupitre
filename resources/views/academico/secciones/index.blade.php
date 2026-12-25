<x-layouts.app title="Secciones" :sub="$periodo ? 'Secciones de cada grado en '.$periodo->nombre.'. Matriculados contra el cupo de cada una' : 'Secciones de cada grado por año lectivo'" section="secciones">
    {{-- Con una sección por grado, "Nueva sección" solo aparece si a algún grado le falta la suya. --}}
    @if ($periodo && ($limite !== 1 || $sinSeccion))
        <x-slot:actions>
            <a href="{{ route('secciones.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable">Nueva sección</a>
        </x-slot:actions>
    @endif

    @if (! $periodo)
        <div class="card empty">
            <strong>Aún no hay años lectivos</strong>
            Las secciones se abren dentro de un año. Crea el año primero.
            <div class="mt-3"><a href="{{ route('periodos.create') }}" class="btn btn-solid btn-sm pressable">Crear año lectivo</a></div>
        </div>
    @else
        <form method="GET" action="{{ route('secciones.index') }}" class="aca-anio" data-aca-autoenvio>
            <label class="aca-anio-label" for="f-periodo">Año lectivo</label>
            <select id="f-periodo" name="periodo" class="input input-select aca-anio-select">
                @foreach ($periodos as $id => $nombre)
                    <option value="{{ $id }}" @selected($id === $periodo->id)>{{ $nombre }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-line btn-sm">Ver</button></noscript>
        </form>

        @if ($limite === 1)
            <p class="field-hint mb-3">Cada grado tiene una sola sección por año; se abre sola al crear el año.</p>
        @endif
        @if ($sinSeccion)
            <div class="card card-pad mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <strong class="block">{{ count($sinSeccion) === 1 ? 'Un grado no tiene sección' : count($sinSeccion).' grados no tienen sección' }} en {{ $periodo->nombre }}</strong>
                    <span class="field-hint">{{ implode(', ', $sinSeccion) }}</span>
                </div>
                <form method="POST" action="{{ route('secciones.faltantes', ['periodo' => $periodo->id]) }}">
                    @csrf
                    <button type="submit" class="btn btn-solid btn-sm pressable">Abrir {{ count($sinSeccion) === 1 ? 'su sección' : 'sus secciones' }}</button>
                </form>
            </div>
        @endif

        <div class="card" data-listado data-endpoint="{{ route('secciones.buscar', ['periodo' => $periodo->id]) }}">
            <x-listado-toolbar :action="route('secciones.index')" :listado="$listado" buscar="Buscar grado o sección…"
                :filtros="['todas' => 'Todas', 'con_cupo' => 'Con cupo', 'llenas' => 'Llenas']" />

            <div data-results aria-live="polite" aria-busy="false">
                @include('academico.secciones._resultados', $listado)
            </div>
        </div>
    @endif
</x-layouts.app>
