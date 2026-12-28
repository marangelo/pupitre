<x-layouts.app title="Años lectivos" sub="Cada año tiene 2 semestres, 4 cortes y sus componentes de nota. Ábrelo para administrar su estructura" section="periodos">
    <x-slot:actions>
        <a href="{{ route('periodos.create') }}" class="btn btn-line pressable">Año desde cero</a>
        <a href="{{ route('periodos.abrir') }}" class="btn btn-solid pressable">Abrir año siguiente</a>
    </x-slot:actions>

    @if ($actual)
        <a href="{{ route('periodos.show', $actual) }}" class="aca-actual pressable mb-4">
            <span class="aca-actual-label">Año con el que trabaja el sistema</span>
            <span class="aca-actual-valor num">{{ $actual->nombre }}</span>
            <span class="aca-actual-sub">{{ $actual->fecha_inicio->format('d/m/Y') }} – {{ $actual->fecha_fin->format('d/m/Y') }} · {{ ['en_curso' => 'En curso', 'proximo' => 'Próximo', 'terminado' => 'Terminado'][$actual->estado()] }}</span>
        </a>
    @endif

    <div class="card" data-listado data-endpoint="{{ route('periodos.buscar') }}">
        <x-listado-toolbar :action="route('periodos.index')" :listado="$listado" :pagina="10" buscar="Buscar año…"
            :filtros="['todos' => 'Todos', 'en_curso' => 'En curso', 'proximos' => 'Próximos', 'terminados' => 'Terminados']" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('academico.periodos._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
