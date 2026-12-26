<x-layouts.app title="Actividades" sub="Paseos, marchas y eventos del año, con sus precios" section="actividades">
    <x-slot:actions>
        @if ($periodo)
            <a href="{{ route('actividades.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid">Nueva actividad</a>
        @endif
    </x-slot:actions>

    @if (! $periodo)
        @include('cobros._sin-periodos')
    @else
        <div class="cobros-barra">
            @include('cobros._periodo', ['action' => route('actividades.index')])
        </div>

        <x-supuesto class="mb-4">No existe la lista de participantes de cada actividad (pendiente: <em>actividad_participantes</em>). Al generar cargos se eligen los alumnos a mano.</x-supuesto>

        <div class="card" data-listado data-endpoint="{{ route('actividades.buscar', ['periodo' => $periodo->id]) }}">
            <x-listado-toolbar :action="route('actividades.index')" :listado="$listado" :filtros="['todas' => 'Todas', 'obligatorias' => 'Obligatorias', 'opcionales' => 'Opcionales']" buscar="Buscar actividad…" />
            <div data-results aria-live="polite" aria-busy="false">
                @include('cobros.actividades._resultados', $listado)
            </div>
        </div>
    @endif
</x-layouts.app>
