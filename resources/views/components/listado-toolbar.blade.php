@props(['action', 'listado', 'filtros' => [], 'buscar' => 'Buscar…', 'pagina' => 25])
{{--
    Barra de un listado con fetch (initListado): filtros segmentados, buscador y filas por página.
    Va dentro de <div class="card" data-listado data-endpoint="…">.
    $listado: ['q' => …, 'f' => …, 'contadores' => [clave => n]] (ver App\Support\Listado).
    $filtros: [clave => texto]. El slot agrega controles propios antes del buscador; $despues, entre
    el buscador y "filas por página". Con class="toolbar-ancha" el buscador ocupa todo el espacio libre.
--}}
<form {{ $attributes->merge(['class' => 'toolbar']) }} role="search" action="{{ $action }}">
    @if ($filtros)
        <div class="seg" role="group" aria-label="Filtro">
            @foreach ($filtros as $clave => $texto)
                <button type="button" class="seg-btn {{ ($listado['f'] ?? '') === $clave ? 'on' : '' }}" data-filtro="{{ $clave }}" aria-pressed="{{ ($listado['f'] ?? '') === $clave ? 'true' : 'false' }}">{{ $texto }}@isset($listado['contadores'][$clave]) <span class="seg-n" data-seg-n="{{ $clave }}">{{ number_format($listado['contadores'][$clave]) }}</span>@endisset</button>
            @endforeach
        </div>
    @endif

    {{ $slot }}

    <label class="search-box">
        <span class="sr-only">{{ $buscar }}</span>
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="{{ $listado['q'] ?? '' }}" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="{{ $buscar }}">
        <button type="button" class="search-clear" data-clear @if (($listado['q'] ?? '') === '') hidden @endif aria-label="Borrar búsqueda">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </label>

    {{ $despues ?? '' }}

    <label class="select-sm toolbar-grow">
        <span class="sr-only">Filas por página</span>
        <select name="per">
            @foreach ([10, 25, 50] as $n)
                <option value="{{ $n }}" @if ($n === $pagina) selected @endif>{{ $n }}</option>
            @endforeach
        </select>
    </label>
</form>
