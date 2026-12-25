<x-layouts.app title="Grados y plan" sub="Los grados del colegio, en orden, y las materias que lleva cada uno" section="grados">
    <x-slot:actions>
        <a href="{{ route('grados.create') }}" class="btn btn-solid pressable">Nuevo grado</a>
    </x-slot:actions>

    <x-supuesto class="mb-4">Los grados que existen y las materias de cada uno aún no están confirmados por el colegio.</x-supuesto>

    <div class="card" data-listado data-endpoint="{{ route('grados.buscar') }}">
        <x-listado-toolbar :action="route('grados.index')" :listado="$listado" buscar="Buscar grado…"
            :filtros="['todos' => 'Todos', 'con_plan' => 'Con plan', 'sin_plan' => 'Sin plan']" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('academico.grados._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
