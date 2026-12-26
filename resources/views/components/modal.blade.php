@props(['id', 'titulo', 'sub' => null, 'abrir' => false])
{{--
    Ventana modal (<dialog>) reutilizable. Se abre con un botón [data-modal-abrir="{{ id }}"] y se cierra
    con [data-modal-cerrar], tocando fuera o con Escape. En el teléfono sube desde abajo.
    abrir=true la abre al cargar (p. ej. volvió con errores de validación). JS: initModales() en ui.js.
--}}
<dialog id="{{ $id }}" class="modal" aria-labelledby="{{ $id }}-titulo" @if ($abrir) data-abrir-al-cargar @endif>
    <div class="modal-panel">
        <div class="modal-cab">
            <div class="min-w-0">
                <h2 id="{{ $id }}-titulo" class="modal-titulo">{{ $titulo }}</h2>
                @if ($sub !== null)
                    <p class="modal-sub">{{ $sub }}</p>
                @endif
            </div>
            <button type="button" class="icon-btn" data-modal-cerrar aria-label="Cerrar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        {{ $slot }}
    </div>
</dialog>
