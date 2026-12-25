<x-layouts.app title="Usuarios" sub="Ejemplo de listado sobre MySQL: busca, filtra, ordena y pagina sin recargar" section="usuarios">
    <div class="card" data-listado data-endpoint="{{ route('usuarios.buscar') }}">
        <form class="toolbar" role="search" action="{{ route('usuarios.index') }}">
            <div class="seg" role="group" aria-label="Estado del correo">
                @foreach (['todos' => 'Todos', 'verificados' => 'Verificados', 'pendientes' => 'Pendientes'] as $clave => $texto)
                    <button type="button" class="seg-btn {{ $listado['f'] === $clave ? 'on' : '' }}" data-filtro="{{ $clave }}" aria-pressed="{{ $listado['f'] === $clave ? 'true' : 'false' }}">{{ $texto }} <span class="seg-n" data-seg-n="{{ $clave }}">{{ number_format($listado['contadores'][$clave] ?? 0) }}</span></button>
                @endforeach
            </div>

            <label class="search-box">
                <span class="sr-only">Buscar por nombre o correo</span>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $listado['q'] }}" autocomplete="off" spellcheck="false" enterkeyhint="search" autofocus placeholder="Buscar por nombre o correo…">
                <button type="button" class="search-clear" data-clear @if ($listado['q'] === '') hidden @endif aria-label="Borrar búsqueda">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </label>

            {{-- La opción "selected" es el valor por defecto de initListado(); el valor de la URL lo aplica el JS. --}}
            <label class="select-sm toolbar-grow">
                <span class="sr-only">Filas por página</span>
                <select name="per">
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}" @if ($n === 10) selected @endif>{{ $n }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <div data-results aria-live="polite" aria-busy="false">
            @include('usuarios._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
