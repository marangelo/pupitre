<x-layouts.app title="Un docente deja el colegio" sub="Cierra a la vez todas sus asignaciones y guías vigentes" section="asignaciones">
    <x-slot:actions>
        <a href="{{ route('asignaciones.index') }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad mb-4">
        <form method="GET" action="{{ route('asignaciones.salida') }}" class="form-grid" data-mat-autoenvio>
            <x-campo.seleccion name="docente" label="Docente" :opciones="$docentes" :value="$docente?->id" vacio="Elige un docente" />
            <noscript><button type="submit" class="btn btn-line">Ver</button></noscript>
        </form>
    </div>

    @if ($docente)
        <div class="card mb-4">
            @if ($asignaciones->isEmpty() && $guias->isEmpty())
                <div class="empty">
                    <strong>{{ $docente->nombres }} no tiene asignaciones vigentes</strong>
                    Nada que cerrar.
                </div>
            @else
                <ul class="mat-lista" role="list">
                    @foreach ($guias as $g)
                        <li class="mat-materia">
                            <span><strong class="text-ink block">Guía de {{ $g->seccion->grado->nombre }} {{ $g->seccion->nombre }}</strong>
                                <span class="td-sub">{{ $g->seccion->periodo->nombre }} · desde {{ $g->fecha_inicio->format('d/m/Y') }}</span></span>
                        </li>
                    @endforeach
                    @foreach ($asignaciones as $a)
                        <li class="mat-materia">
                            <span><strong class="text-ink block">{{ $a->materia->nombre }} · {{ $a->seccion->grado->nombre }} {{ $a->seccion->nombre }}</strong>
                                <span class="td-sub">{{ $a->seccion->periodo->nombre }} · desde {{ $a->fecha_inicio->format('d/m/Y') }}@if ($a->fecha_fin) · hasta {{ $a->fecha_fin->format('d/m/Y') }}@endif</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($asignaciones->isNotEmpty() || $guias->isNotEmpty())
            <div class="card card-pad">
                <form method="POST" action="{{ route('asignaciones.salida.store') }}" class="form-grid" novalidate
                      data-swal-confirm="¿Cerrar todo lo de {{ $docente->nombres }} {{ $docente->apellidos }}?" data-swal-texto="Sus materias y guías quedarán sin docente desde el día siguiente. El historial y las notas se conservan." data-swal-boton="Sí, cerrar todo" data-swal-peligro>
                    @csrf
                    <input type="hidden" name="docente_id" value="{{ $docente->id }}">
                    <x-campo.texto name="fecha_fin" label="Último día" type="date" :value="now()->toDateString()" required />
                    <x-campo.texto name="motivo_fin" label="Motivo" maxlength="100" required placeholder="Ej.: retiro voluntario" />
                    <x-form-acciones guardar="Cerrar todas" />
                </form>
            </div>
        @endif

        <p class="field-hint mt-4">
            La salida en su expediente (fecha de salida, inactivo y su usuario desactivado) se registra en Docentes.
            @if ($rutaDocente)<a href="{{ $rutaDocente }}" class="text-azul font-semibold">Ir al expediente</a>@endif
        </p>
    @endif
</x-layouts.app>
