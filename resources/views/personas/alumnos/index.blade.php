<x-layouts.app title="Alumnos" :sub="'Se registran una sola vez; cada año se les agrega una matrícula'.($listado['periodo'] ? ' · Grado y sección de '.$listado['periodo']->nombre : '')" section="alumnos">
    <x-slot:actions>
        <a href="{{ route('alumnos.create') }}" class="btn btn-solid pressable">Nuevo alumno</a>
    </x-slot:actions>

    <div class="card" data-listado data-endpoint="{{ route('alumnos.buscar') }}">
        <x-listado-toolbar :action="route('alumnos.index')" :listado="$listado"
                           :filtros="['activos' => 'Activos', 'inactivos' => 'Inactivos', 'todos' => 'Todos']"
                           buscar="Buscar por documento, código o apellido…" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('personas.alumnos._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
