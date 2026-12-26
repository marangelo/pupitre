{{--
    Ventana "Registrar pago": se busca al alumno (o al encargado, para cobrar a toda la familia) y se abre
    su cobro con los cargos pendientes. Usa la búsqueda en vivo de matricula.js (data-mat-buscar).
    Los botones la abren con data-modal-abrir="pago-buscar"; sin JS siguen el enlace a la página de búsqueda.
--}}
<x-modal id="pago-buscar" titulo="Registrar pago" sub="¿Quién paga? Busca al alumno o al encargado">
    <div data-mat-buscar data-endpoint="{{ route('pagos.create', ['parcial' => 1]) }}">
        <label class="search-box vincular-busqueda">
            <span class="sr-only">Buscar alumno o encargado</span>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" autocomplete="off" spellcheck="false" enterkeyhint="search" data-mat-q placeholder="Alumno, código, encargado o teléfono…">
        </label>
        <div class="vincular-resultados" data-mat-resultados aria-live="polite">
            <p class="field-hint">Escribe el nombre o el código del alumno, o el nombre, la cédula o el teléfono del encargado.</p>
        </div>
    </div>
</x-modal>