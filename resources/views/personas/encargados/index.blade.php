<x-layouts.app title="Encargados" sub="Padres, madres y tutores. Solo ven en línea a los hijos con acceso marcado" section="encargados">
    <x-slot:actions>
        <a href="{{ route('encargados.create') }}" class="btn btn-solid pressable">Nuevo encargado</a>
    </x-slot:actions>

    <div class="card" data-listado data-endpoint="{{ route('encargados.buscar') }}">
        <x-listado-toolbar :action="route('encargados.index')" :listado="$listado"
                           :filtros="['todos' => 'Todos', 'con_cuenta' => 'Con acceso', 'sin_cuenta' => 'Sin acceso']"
                           buscar="Buscar por nombre, documento o teléfono…" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('personas.encargados._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
