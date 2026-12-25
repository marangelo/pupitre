<x-layouts.app title="Matrículas" :sub="$periodo ? 'Año lectivo '.$periodo->nombre.' · una matrícula por alumno y año' : 'Una matrícula por alumno y año'" section="matriculas">
    <x-slot:actions>
        @if ($periodo)
            <a href="{{ route('matriculas.continuidad', ['periodo' => $periodo->id]) }}" class="btn btn-line pressable">Pasar a continuidad</a>
            <a href="{{ route('matriculas.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable">Nueva matrícula</a>
        @endif
    </x-slot:actions>

    @if (! $periodo)
        <div class="card">
            <div class="empty">
                <strong>Aún no hay años lectivos</strong>
                Crea el año lectivo y sus secciones para empezar a matricular.
                @if (Route::has('periodos.index'))
                    <div class="mt-4"><a href="{{ route('periodos.index') }}" class="btn btn-solid pressable">Ir a Años lectivos</a></div>
                @endif
            </div>
        </div>
    @else
        @if ($secciones->isEmpty())
            <div class="card mb-4">
                <div class="empty">
                    <strong>Aún no hay secciones en {{ $periodo->nombre }}</strong>
                    Sin secciones no se puede matricular.
                    @if (Route::has('secciones.index'))
                        <div class="mt-4"><a href="{{ route('secciones.index', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable">Crear sección</a></div>
                    @endif
                </div>
            </div>
        @else
            {{-- Cupo de cada sección: tocar una filtra el listado. --}}
            <nav class="mat-cupos mb-4" aria-label="Secciones de {{ $periodo->nombre }}">
                <a href="{{ route('matriculas.index', ['periodo' => $periodo->id]) }}" @class(['mat-cupo pressable', 'on' => ! $seccionId]) @if (! $seccionId) aria-current="true" @endif>
                    <span class="mat-cupo-nombre">Todas</span>
                    <span class="mat-cupo-sub num">{{ number_format($secciones->sum('ocupados')) }} / {{ number_format($secciones->sum('cupo_maximo')) }}</span>
                </a>
                @foreach ($secciones as $s)
                    @php($lleno = $s->disponibles === 0)
                    <a href="{{ route('matriculas.index', ['periodo' => $periodo->id, 'seccion' => $s->id]) }}" @class(['mat-cupo pressable', 'on' => $seccionId === $s->id, 'lleno' => $lleno]) @if ($seccionId === $s->id) aria-current="true" @endif>
                        <span class="mat-cupo-nombre">{{ $s->grado->nombre }} {{ $s->nombre }}</span>
                        <span class="mat-cupo-sub"><span class="num">{{ $s->ocupados }}/{{ $s->cupo_maximo }}</span> · {{ $lleno ? 'llena' : 'quedan '.$s->disponibles }}</span>
                        <span class="mat-cupo-barra" aria-hidden="true"><i style="width: {{ $s->cupo_maximo ? min(100, round($s->ocupados * 100 / $s->cupo_maximo)) : 100 }}%"></i></span>
                    </a>
                @endforeach
            </nav>
        @endif

        <x-supuesto class="mb-4">Las matrículas retiradas liberan su cupo (<code>config/matricula.php</code>, estados_que_ocupan_cupo).</x-supuesto>

        <div class="card" data-listado data-endpoint="{{ route('matriculas.buscar', array_filter(['periodo' => $periodo->id, 'seccion' => $seccionId])) }}">
            <x-listado-toolbar :action="route('matriculas.index')" :listado="$listado" buscar="Buscar alumno por nombre, código o documento…"
                               :filtros="['todas' => 'Todas', 'pendiente' => 'Pendientes', 'activa' => 'Activas', 'retirada' => 'Retiradas', 'finalizada' => 'Finalizadas']">
                <label class="select-sm" data-mat-recargar="{{ route('matriculas.index') }}">
                    <span class="sr-only">Año lectivo</span>
                    <select name="periodo" data-mat-param="periodo" data-mat-limpia="seccion">
                        @foreach ($periodos as $id => $nombre)
                            <option value="{{ $id }}" @selected($id === $periodo->id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($secciones->isNotEmpty())
                    <label class="select-sm" data-mat-recargar="{{ route('matriculas.index') }}">
                        <span class="sr-only">Sección</span>
                        <select name="seccion" data-mat-param="seccion">
                            <option value="">Todas las secciones</option>
                            @foreach ($secciones as $s)
                                <option value="{{ $s->id }}" @selected($seccionId === $s->id)>{{ $s->grado->nombre }} {{ $s->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </x-listado-toolbar>

            <div data-results aria-live="polite" aria-busy="false">
                @include('matricula.matriculas._resultados', $listado)
            </div>
        </div>
    @endif
</x-layouts.app>
