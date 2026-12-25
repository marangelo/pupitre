{{-- @include('cobros._periodo', ['action' => …, 'extra' => [...]]) con $periodos y $periodo en la vista. --}}
{{-- Selector del año lectivo: un GET que recarga la pantalla (cobros.js lo envía al cambiar). --}}
@if ($periodos->isNotEmpty())
    <form method="GET" action="{{ $action }}" class="cobros-periodo no-print" data-cobros-autoenvio>
        @foreach (($extra ?? []) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <label class="select-sm">
            <span>Año lectivo</span>
            <select name="periodo" aria-label="Año lectivo">
                @foreach ($periodos as $p)
                    <option value="{{ $p->id }}" @selected($periodo?->id === $p->id)>{{ $p->nombre }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button type="submit" class="btn btn-line btn-sm">Ver</button></noscript>
    </form>
@endif
