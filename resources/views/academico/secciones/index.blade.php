<x-layouts.app title="Secciones" :sub="$periodo ? 'Secciones de cada grado en '.$periodo->nombre.'. Matriculados contra el cupo de cada una' : 'Secciones de cada grado por año lectivo'" section="secciones">
    {{-- Con límite de 1 sección por grado, "Nueva sección" solo aparece si a algún grado le falta la suya. --}}
    @if ($periodo && ($limite !== 1 || $sinSeccion))
        <x-slot:actions>
            <button type="button" class="btn btn-solid pressable" data-modal-abrir="nueva-seccion">Nueva sección</button>
        </x-slot:actions>
    @endif

    @if (! $periodo)
        <div class="card empty">
            <strong>Aún no hay años lectivos</strong>
            Las secciones se abren dentro de un año. Crea el año primero.
            <div class="mt-3"><a href="{{ route('periodos.create') }}" class="btn btn-solid btn-sm pressable">Crear año lectivo</a></div>
        </div>
    @else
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
            <x-listado-toolbar class="toolbar-ancha" :action="route('secciones.index')" :listado="$listado" buscar="Buscar grado o sección…">
                <x-slot:despues>
                    {{-- Sin name: no viaja en la búsqueda; al cambiarlo se recarga la página con ?periodo= --}}
                    <label class="select-sm">
                        <span>Año</span>
                        <select data-ir-periodo aria-label="Año lectivo">
                            @foreach ($periodos as $id => $nombre)
                                <option value="{{ $id }}" @selected($id === $periodo->id)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                </x-slot:despues>
            </x-listado-toolbar>

            <div data-results aria-live="polite" aria-busy="false">
                @include('academico.secciones._resultados', $listado)
            </div>
        </div>
    @endif

    @if ($periodo && $grados && ($limite !== 1 || $sinSeccion))
        {{-- Nueva sección en ventana modal. Si vuelve con errores, se reabre con lo escrito. --}}
        @php($conErrores = $errors->any() && old('_modal') === 'nueva-seccion')
        <x-modal id="nueva-seccion" titulo="Nueva sección" :sub="'Un grupo de un grado en '.$periodo->nombre" :abrir="$conErrores">
            <form method="POST" action="{{ route('secciones.store') }}" class="form-grid" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="nueva-seccion">
                <input type="hidden" name="periodo_id" value="{{ $periodo->id }}">
                <x-campo.seleccion name="grado_id" label="Grado" :opciones="$grados" :value="$conErrores ? old('grado_id') : null" vacio="Elige un grado" required />
                <div class="form-grid-2">
                    <x-campo.texto name="nombre" label="Sección" :value="$conErrores ? old('nombre') : null" maxlength="10" required autocapitalize="characters" hint="Ej.: A, B" />
                    <x-campo.texto name="cupo_maximo" label="Cupo máximo" type="number" :value="$conErrores ? old('cupo_maximo') : config('academico.cupo_sugerido', 30)" min="1" max="200" inputmode="numeric" required />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                    <button type="submit" class="btn btn-solid pressable">Crear sección</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
