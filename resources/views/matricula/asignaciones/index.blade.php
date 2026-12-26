@php($nombreSeccion = $seccion ? $seccion->grado->nombre.' '.$seccion->nombre : null)
<x-layouts.app title="Docentes por sección"
               :sub="$seccion ? $nombreSeccion.' · '.$periodo->nombre.' · vigentes al '.$referencia->format('d/m/Y') : ($periodo ? 'Año lectivo '.$periodo->nombre.' · quién da cada materia y quién es el guía' : 'Quién da cada materia y quién es el guía')"
               section="asignaciones">
    <x-slot:actions>
        @if ($seccion)
            <a href="{{ route('asignaciones.index', ['periodo' => $periodo->id]) }}" class="btn btn-line pressable">← Todas las secciones</a>
            <a href="{{ route('asignaciones.historial', $seccion) }}" class="btn btn-line pressable">Historial</a>
        @else
            <a href="{{ route('asignaciones.salida') }}" class="btn btn-line pressable">Un docente deja el colegio</a>
        @endif
    </x-slot:actions>

    @if (! $periodo)
        <div class="card"><div class="empty"><strong>Aún no hay años lectivos</strong>Crea el año lectivo y sus secciones para asignar docentes.</div></div>
    @else
        <div class="card card-pad mb-4">
            <form method="GET" action="{{ route('asignaciones.index') }}" class="form-grid-2" data-mat-autoenvio>
                <x-campo.seleccion name="periodo" label="Año lectivo" :opciones="$periodos" :value="$periodo->id" data-mat-limpia="seccion" />
                <x-campo.seleccion name="seccion" label="Sección" :value="$seccion?->id" vacio="Todas (resumen)"
                                   :opciones="$secciones->mapWithKeys(fn ($s) => [$s->id => $s->grado->nombre.' '.$s->nombre])->all()" />
                <noscript><button type="submit" class="btn btn-line">Ver</button></noscript>
            </form>
        </div>

        @if ($secciones->isEmpty())
            <div class="card">
                <div class="empty">
                    <strong>Aún no hay secciones en {{ $periodo->nombre }}</strong>
                    Crea las secciones del año para asignarles docentes.
                    @if (Route::has('secciones.index'))
                        <div class="mt-4"><a href="{{ route('secciones.index', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable">Crear sección</a></div>
                    @endif
                </div>
            </div>
        @elseif (! $seccion)
            {{-- Resumen: cada sección con su avance y su guía. --}}
            <div class="mat-grilla-secciones">
                @foreach ($secciones as $s)
                    @php($guiaS = $s->guias->first())
                    @php($completa = $s->en_plan > 0 && $s->con_docente >= $s->en_plan)
                    <a href="{{ route('asignaciones.index', ['periodo' => $periodo->id, 'seccion' => $s->id]) }}" class="card card-pad mat-tarjeta pressable">
                        <span class="flex items-start justify-between gap-2">
                            <strong class="text-ink text-[17px]">{{ $s->grado->nombre }} {{ $s->nombre }}</strong>
                            @if ($s->en_plan === 0)
                                <span class="tag tag-neutral">Sin plan</span>
                            @elseif ($completa)
                                <span class="tag tag-ok">Completa</span>
                            @else
                                <span class="tag tag-warn">Faltan {{ $s->en_plan - $s->con_docente }}</span>
                            @endif
                        </span>
                        <span class="td-sub mt-1"><span class="num">{{ $s->con_docente }}/{{ $s->en_plan }}</span> materias con docente</span>
                        <span class="mat-cupo-barra mt-2" aria-hidden="true"><i style="width: {{ $s->en_plan ? min(100, round($s->con_docente * 100 / $s->en_plan)) : 0 }}%"></i></span>
                        <span class="td-sub mt-2">Guía: {{ $guiaS ? $guiaS->docente->nombres.' '.$guiaS->docente->apellidos : 'sin asignar' }}</span>
                    </a>
                @endforeach
            </div>
        @else
            {{-- Grilla de una sección: guía + cada materia del plan con su docente. --}}
            <section class="card card-pad mb-4" aria-labelledby="t-guia">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="t-guia" class="field-label">Docente guía</h2>
                        @if ($guia)
                            <p class="text-ink text-[16px] font-semibold">{{ $guia->docente->nombres }} {{ $guia->docente->apellidos }}</p>
                            <p class="td-sub">Desde {{ $guia->fecha_inicio->format('d/m/Y') }}@if ($guia->fecha_fin) hasta {{ $guia->fecha_fin->format('d/m/Y') }}@endif</p>
                        @else
                            <p class="td-sub">Sin guía asignado.</p>
                        @endif
                    </div>
                    <div class="mat-acciones">
                        @if ($guia)
                            <a href="{{ route('asignaciones.guia', ['seccion' => $seccion->id]) }}" class="btn btn-line btn-sm pressable">Relevo</a>
                            <a href="{{ route('asignaciones.guia.cerrar', $guia) }}" class="btn btn-line btn-sm pressable">Cerrar</a>
                        @else
                            <a href="{{ route('asignaciones.guia', ['seccion' => $seccion->id]) }}" class="btn btn-solid btn-sm pressable">Asignar guía</a>
                        @endif
                    </div>
                </div>
                <p class="field-hint mt-2">Ser guía no da permiso para poner notas de otras materias.</p>
            </section>

            <div class="card">
                @if ($plan->isEmpty())
                    <div class="empty">
                        <strong>{{ $seccion->grado->nombre }} aún no tiene plan de estudio</strong>
                        Agrega sus materias para poder asignar docentes.
                        @if (Route::has('grados.index'))
                            <div class="mt-4"><a href="{{ route('grados.index') }}" class="btn btn-solid pressable">Ir a Grados y plan</a></div>
                        @endif
                    </div>
                @else
                    @php($pendientes = $plan->filter(fn ($m) => ! $actuales->has($m->id)))
                    {{-- Un solo formulario: cada materia sin docente trae su selector; "Mismo docente para todas" los llena. --}}
                    <form method="POST" action="{{ route('asignaciones.lote') }}" novalidate data-asig-lote>
                        @csrf
                        <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
                        @if ($pendientes->isNotEmpty())
                            <div class="asig-barra">
                                <x-campo.seleccion name="_todas" label="Mismo docente para todas" :opciones="$docentesActivos" vacio="Elige para llenar las {{ $pendientes->count() }} sin docente" data-asig-todas />
                                <x-campo.fecha name="fecha_inicio" label="Desde" :value="$inicioSugerido" required />
                            </div>
                            @error('docentes')<div class="alerta mx-4 mb-3" role="alert">{{ $message }}</div>@enderror
                        @endif
                        <ul class="mat-lista" role="list" aria-label="Materias de {{ $nombreSeccion }}">
                            @foreach ($plan as $materia)
                                @php($a = $actuales->get($materia->id))
                                <li class="mat-materia">
                                    <div class="min-w-0">
                                        <strong class="text-ink block">{{ $materia->nombre }}</strong>
                                        @if ($a)
                                            <span class="td-sub">
                                                {{ $a->docente->nombres }} {{ $a->docente->apellidos }}
                                                @if (! $a->docente->activo)<span class="tag tag-bad ml-1">Inactivo</span>@endif
                                            </span>
                                            <span class="td-sub">
                                                @if ($a->fecha_inicio->gt($referencia)) Empieza el @else Desde @endif {{ $a->fecha_inicio->format('d/m/Y') }}@if ($a->fecha_fin) · hasta {{ $a->fecha_fin->format('d/m/Y') }}@endif
                                            </span>
                                        @else
                                            <span class="td-sub text-warn font-semibold">Sin docente</span>
                                        @endif
                                    </div>
                                    <div class="mat-acciones">
                                        @if ($a)
                                            <a href="{{ route('asignaciones.relevo', $a) }}" class="btn btn-line btn-sm pressable" aria-label="Relevo en {{ $materia->nombre }}">Relevo</a>
                                            <a href="{{ route('asignaciones.cerrar', $a) }}" class="btn btn-line btn-sm pressable" aria-label="Cerrar asignación de {{ $materia->nombre }}">Cerrar</a>
                                        @else
                                            <label class="select-sm asig-select">
                                                <span class="sr-only">Docente de {{ $materia->nombre }}</span>
                                                <select name="docentes[{{ $materia->id }}]" data-asig-materia>
                                                    <option value="">Sin docente</option>
                                                    @foreach ($docentesActivos as $id => $nombre)
                                                        <option value="{{ $id }}" @selected((string) old('docentes.'.$materia->id) === (string) $id)>{{ $nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if ($pendientes->isNotEmpty())
                            <div class="asig-pie">
                                <span class="td-sub" data-asig-cuenta>Ninguna materia elegida</span>
                                <button type="submit" class="btn btn-solid pressable" data-asig-guardar disabled>Guardar asignaciones</button>
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        @endif
    @endif
</x-layouts.app>
