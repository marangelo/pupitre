@props(['p', 'nombre' => 'registros'])
{{--
    Pie de tabla con "Mostrando X–Y de Z" y paginador (botones [data-page] que maneja initListado).
    $p: LengthAwarePaginator.
--}}
@php
    $pagina = $p->currentPage();
    $paginas = $p->lastPage();
    $ini = max(1, min($pagina - 2, $paginas - 4));
    $ventana = range($ini, min($paginas, $ini + 4));
@endphp
<div class="tfoot">
    <span>Mostrando {{ number_format($p->firstItem() ?? 0) }}–{{ number_format($p->lastItem() ?? 0) }} de {{ number_format($p->total()) }} {{ $nombre }}</span>
    @if ($paginas > 1)
        <nav class="pager" aria-label="Paginación">
            <button type="button" class="pager-btn" data-page="{{ $pagina - 1 }}" @disabled($pagina <= 1) aria-label="Página anterior">‹</button>
            @if ($ventana[0] > 1)
                <button type="button" class="pager-btn" data-page="1">1</button>
                @if ($ventana[0] > 2)<span class="pager-btn" aria-hidden="true">…</span>@endif
            @endif
            @foreach ($ventana as $n)
                <button type="button" @class(['pager-btn', 'on' => $n === $pagina]) data-page="{{ $n }}" @if ($n === $pagina) aria-current="page" @endif>{{ $n }}</button>
            @endforeach
            @if (end($ventana) < $paginas)
                @if (end($ventana) < $paginas - 1)<span class="pager-btn" aria-hidden="true">…</span>@endif
                <button type="button" class="pager-btn" data-page="{{ $paginas }}">{{ $paginas }}</button>
            @endif
            <button type="button" class="pager-btn" data-page="{{ $pagina + 1 }}" @disabled($pagina >= $paginas) aria-label="Página siguiente">›</button>
        </nav>
    @endif
</div>
