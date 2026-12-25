<x-layouts.app title="Boletines" sub="Notas por corte, semestre y final de cada alumno. Se calculan al momento: siempre están al día" section="boletines">
    @if ($seccion)
        <x-slot:actions>
            <a href="{{ route('boletines.seccion', $seccion) }}" class="btn btn-solid pressable">Imprimir {{ $seccion->grado->nombre }} {{ $seccion->nombre }}</a>
        </x-slot:actions>
    @endif

    @if (! $periodo)
        <div class="card empty">
            <strong>Aún no hay años lectivos</strong>
            Crea el año en «Años lectivos» y matricula a los alumnos.
        </div>
    @else
        <form method="GET" action="{{ route('boletines.index') }}" class="boletines-filtros mb-3" data-autoenvio>
            <label class="field">
                <span class="field-label">Año</span>
                <select name="periodo" class="input input-select">
                    @foreach ($periodos as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $periodo->id)>{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">
                <span class="field-label">Sección</span>
                <select name="seccion" class="input input-select">
                    <option value="">Todas</option>
                    @foreach ($secciones as $s)
                        <option value="{{ $s->id }}" @selected($s->id === $seccion?->id)>{{ $s->grado->nombre }} {{ $s->nombre }} ({{ $s->activas_count }})</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-line">Ver</button></noscript>
        </form>

        <div class="card" data-listado data-endpoint="{{ route('boletines.buscar', ['periodo' => $periodo->id, 'seccion' => $seccion?->id]) }}">
            <form class="toolbar" role="search" action="{{ route('boletines.index') }}">
                <div class="seg" role="group" aria-label="Estado de la matrícula">
                    @foreach (['activas' => 'Activas', 'todas' => 'Todas', 'retiradas' => 'Retiradas'] as $clave => $texto)
                        <button type="button" class="seg-btn {{ $listado['f'] === $clave ? 'on' : '' }}" data-filtro="{{ $clave }}" aria-pressed="{{ $listado['f'] === $clave ? 'true' : 'false' }}">{{ $texto }} <span class="seg-n" data-seg-n="{{ $clave }}">{{ number_format($listado['contadores'][$clave] ?? 0) }}</span></button>
                    @endforeach
                </div>

                <label class="search-box">
                    <span class="sr-only">Buscar alumno por nombre o código</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $listado['q'] }}" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="Buscar alumno o código…">
                    <button type="button" class="search-clear" data-clear @if ($listado['q'] === '') hidden @endif aria-label="Borrar búsqueda">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </label>

                <label class="select-sm toolbar-grow">
                    <span class="sr-only">Filas por página</span>
                    <select name="per">
                        @foreach (\App\Support\Listado::POR_PAGINA as $n)
                            <option value="{{ $n }}" @if ($n === 25) selected @endif>{{ $n }}</option>
                        @endforeach
                    </select>
                </label>
            </form>

            <div data-results aria-live="polite" aria-busy="false">
                @include('notas.boletines._resultados', $listado)
            </div>
        </div>
    @endif
</x-layouts.app>
