<x-layouts.app title="Pagos y recibos" sub="Lo que se recibe. Un recibo puede cubrir varios cargos, también de hermanos; se anula, no se borra" section="pagos">
    <x-slot:actions>
        <a href="{{ route('pagos.create') }}" class="btn btn-solid" data-modal-abrir="pago-buscar">Registrar pago</a>
    </x-slot:actions>

    <form method="GET" action="{{ route('pagos.index') }}" class="cobros-barra no-print" data-cobros-autoenvio>
        <label class="select-sm">
            <span>Método</span>
            <select name="metodo" class="!w-auto">
                <option value="">Todos</option>
                @foreach ($metodos as $v => $t)
                    <option value="{{ $v }}" @selected($filtros['metodo'] === $v)>{{ $t }}</option>
                @endforeach
            </select>
        </label>
        <div class="select-sm">
            <span aria-hidden="true">Desde</span>
            <x-campo.fecha name="desde" label="Desde" compacto :value="$filtros['desde']" :max="now()" />
        </div>
        <div class="select-sm">
            <span aria-hidden="true">Hasta</span>
            <x-campo.fecha name="hasta" label="Hasta" compacto :value="$filtros['hasta']" :max="now()" />
        </div>
        @if ($filtros['metodo'] || $filtros['desde'] || $filtros['hasta'])
            <a href="{{ route('pagos.index') }}" class="btn btn-line btn-sm">Quitar filtros</a>
        @endif
        <noscript><button type="submit" class="btn btn-line btn-sm">Filtrar</button></noscript>
    </form>

    <div class="card" data-listado data-endpoint="{{ route('pagos.buscar', array_filter($filtros)) }}">
        <x-listado-toolbar :action="route('pagos.index')" :listado="$listado" :filtros="['todos' => 'Todos', 'vigentes' => 'Vigentes', 'anulados' => 'Anulados']" buscar="Recibo, referencia, alumno o encargado…" />
        <div data-results aria-live="polite" aria-busy="false">
            @include('cobros.pagos._resultados', $listado)
        </div>
    </div>

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
