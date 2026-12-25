<x-layouts.app title="Docentes" sub="Se asignan a sección y materia. Al dejar el colegio se registra su salida; no se borran" section="docentes">
    <x-slot:actions>
        <a href="{{ route('docentes.create') }}" class="btn btn-solid pressable">Nuevo docente</a>
    </x-slot:actions>

    <div class="card" data-listado data-endpoint="{{ route('docentes.buscar') }}">
        <x-listado-toolbar :action="route('docentes.index')" :listado="$listado"
                           :filtros="['activos' => 'Activos', 'retirados' => 'Retirados', 'todos' => 'Todos']"
                           buscar="Buscar por nombre, documento o especialidad…" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('personas.docentes._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
