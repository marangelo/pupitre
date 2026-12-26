<x-layouts.app title="Generar cargos" :sub="$actividad->nombre.' · '.$actividad->periodo->nombre" section="actividades">
    <a href="{{ route('actividades.show', $actividad) }}" class="cobros-volver no-print">← Volver a la actividad</a>

    <x-supuesto class="mb-4">La lista de participantes no existe todavía (pendiente: <em>actividad_participantes</em>). Marca a los alumnos que participan; a cada uno se le cobra el precio más específico.</x-supuesto>

    @unless ($tienePrecios)
        <div class="alerta mb-4">La actividad no tiene precios. <a href="{{ route('actividades.show', $actividad) }}" class="font-semibold underline">Agrega al menos uno</a>.</div>
    @endunless

    <form method="GET" action="{{ route('actividades.generar', $actividad) }}" class="cobros-barra no-print" data-cobros-autoenvio>
        <label class="select-sm">
            <span>Sección</span>
            <select name="seccion" class="!w-auto">
                <option value="">Todas</option>
                @foreach ($secciones as $s)
                    <option value="{{ $s->id }}" @selected($seccionId === $s->id)>{{ $s->grado }} {{ $s->nombre }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button type="submit" class="btn btn-line btn-sm">Filtrar</button></noscript>
    </form>

    <form method="POST" action="{{ route('actividades.generar.store', $actividad) }}" class="card" data-cobros-participantes>
        @csrf
        @if ($matriculas->isEmpty())
            <div class="empty">
                <strong>No hay alumnos matriculados</strong>
                No hay matrículas activas o pendientes en {{ $actividad->periodo->nombre }}@if ($seccionId) en esta sección @endif.
            </div>
        @else
            <div class="cobros-card-head">
                <label class="check !border-0 !p-0">
                    <input type="checkbox" data-marcar-todos>
                    <span><strong class="text-ink text-[14px]">Marcar todos</strong> <span class="field-hint" data-conteo>0 elegidos</span></span>
                </label>
            </div>
            @error('matriculas')<p class="field-error px-4">{{ $message }}</p>@enderror
            <ul class="cobros-lista-check" role="list">
                @foreach ($matriculas as $m)
                    <li>
                        <label class="cobros-check-fila @if ($m->cargos > 0) is-hecho @endif">
                            <input type="checkbox" name="matriculas[]" value="{{ $m->id }}" @checked(in_array($m->id, old('matriculas', [])))>
                            <span class="min-w-0 flex-1">
                                <strong class="text-ink block truncate">{{ $m->apellidos }}, {{ $m->nombres }}</strong>
                                <span class="td-sub">{{ $m->grado }} {{ $m->seccion }} · {{ $m->codigo }} · {{ $m->sexo === 'femenino' ? 'F' : 'M' }}</span>
                            </span>
                            @if ($m->cargos > 0)<span class="tag tag-ok">Ya tiene cargo</span>@endif
                        </label>
                    </li>
                @endforeach
            </ul>
            <div class="card-pad border-line border-t">
                <p class="field-hint mb-3">A quien ya tiene el cargo no se le vuelve a cobrar.</p>
                <x-form-acciones guardar="Generar cargos" :cancelar="route('actividades.show', $actividad)" />
            </div>
        @endif
    </form>
</x-layouts.app>
