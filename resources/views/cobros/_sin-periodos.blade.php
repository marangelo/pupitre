<div class="card">
    <div class="empty">
        <strong>Aún no hay años lectivos</strong>
        Los precios y los cargos cuelgan de un año lectivo.
        @if (Route::has('periodos.index'))
            <a href="{{ route('periodos.index') }}" class="text-azul font-semibold">Crear el año lectivo</a>
        @endif
    </div>
</div>
