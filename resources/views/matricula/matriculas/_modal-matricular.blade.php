{{--
    Ventana "Matricular": se busca al alumno y se abre su matrícula con sus datos y la sección sugerida.
    Si es la primera vez que viene, se registra (alta) y vuelve aquí a matricularlo. JS: resources/js/modulos/matricula.js (data-mat-buscar).
--}}
<x-modal id="matricular" titulo="Matricular" :sub="'Año lectivo '.$periodo->nombre">
    <div data-mat-buscar data-endpoint="{{ route('matriculas.create', ['periodo' => $periodo->id, 'parcial' => 1]) }}">
        <label class="search-box vincular-busqueda">
            <span class="sr-only">Buscar alumno</span>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" autocomplete="off" spellcheck="false" enterkeyhint="search" data-mat-q placeholder="Nombre, código o cédula…">
        </label>
        <div class="vincular-resultados" data-mat-resultados aria-live="polite">
            <p class="field-hint">Escribe el nombre, el código o la cédula del alumno.</p>
        </div>
        <div class="mat-modal-pie">
            @if (Route::has('alumnos.create'))
                <p>¿Primera vez en el colegio? <a class="text-azul font-semibold" href="{{ route('alumnos.create', ['matricular' => $periodo->id]) }}">Registrar alumno nuevo</a></p>
            @endif
            <p>¿Toda una sección del año anterior? <a class="text-azul font-semibold" href="{{ route('matriculas.continuidad', ['periodo' => $periodo->id]) }}">Matricular en grupo</a></p>
        </div>
    </div>
</x-modal>