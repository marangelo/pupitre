<x-layouts.app title="Matrículas" :sub="$periodo ? 'Año lectivo '.$periodo->nombre.' · una matrícula por alumno y año' : 'Una matrícula por alumno y año'" section="matriculas">
    <x-slot:actions>
        @if ($periodo)
            <a href="{{ route('matriculas.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable" data-modal-abrir="matricular">Matricular</a>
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
                                <option value="{{ $s->id }}" @selected($seccionId === $s->id)>{{ $s->grado->nombre }} {{ $s->nombre }} · {{ $s->disponibles === 0 ? 'llena' : 'quedan '.$s->disponibles }}</option>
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
    @if ($periodo)
        @include('matricula.matriculas._modal-matricular')
    @endif
</x-layouts.app>
