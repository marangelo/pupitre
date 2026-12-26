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
                    {{--
                        Materias sin profesor: "Asignar" abre la lista de profesores; lo elegido queda "por asignar"
                        en la fila y "Guardar asignaciones" (arriba) guarda todas juntas. Con profesor: "Cambiar" = relevo.
                    --}}
                    <form method="POST" action="{{ route('asignaciones.lote') }}" novalidate data-asig-lote id="asig-lote">
                        @csrf
                        <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
                        @if ($pendientes->isNotEmpty())
                            <div class="asig-barra">
                                <p class="td-sub" data-asig-cuenta>Toca «Asignar» en cada materia para elegir su profesor.</p>
                                <div class="asig-barra-acciones">
                                    <x-campo.fecha name="fecha_inicio" label="Desde" :value="old('fecha_inicio', $inicioSugerido)" required />
                                    <button type="submit" class="btn btn-solid pressable" data-asig-guardar disabled>Guardar asignaciones</button>
                                </div>
                            </div>
                            @error('docentes')<div class="alerta mx-4 my-3" role="alert">{{ $message }}</div>@enderror
                        @endif
                        <ul class="mat-lista" role="list" aria-label="Materias de {{ $nombreSeccion }}">
                            @foreach ($plan as $materia)
                                @php($a = $actuales->get($materia->id))
                                @php($elegido = $a ? null : old('docentes.'.$materia->id))
                                <li class="mat-materia" @unless ($a) data-asig-fila="{{ $materia->id }}" @endunless>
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
                                            <input type="hidden" name="docentes[{{ $materia->id }}]" value="{{ $elegido }}" data-asig-valor>
                                            <span @class(['td-sub font-semibold', 'text-azul' => $elegido, 'text-warn' => ! $elegido]) data-asig-estado>
                                                @if ($elegido && isset($docentesActivos[$elegido]))
                                                    Por asignar: {{ $docentesActivos[$elegido] }}
                                                @else
                                                    Sin profesor
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mat-acciones">
                                        @if ($a)
                                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-relevo" data-asig-relevo
                                                    data-accion="{{ route('asignaciones.relevar', $a) }}" data-materia="{{ $materia->nombre }}" data-actual="{{ $a->docente_id }}"
                                                    data-fecha="{{ \App\Http\Controllers\Matricula\AsignacionController::inicioSugerido($periodo, $a->fecha_inicio->copy()->addDay()) }}"
                                                    aria-label="Cambiar profesor de {{ $materia->nombre }}">Cambiar</button>
                                            <a href="{{ route('asignaciones.cerrar', $a) }}" class="btn btn-line btn-sm pressable" aria-label="Cerrar asignación de {{ $materia->nombre }}">Cerrar</a>
                                        @else
                                            <button type="button" class="btn btn-solid btn-sm pressable" data-modal-abrir="asig-elegir" data-asig-abrir="{{ $materia->id }}" data-materia="{{ $materia->nombre }}"
                                                    aria-label="Asignar profesor a {{ $materia->nombre }}">{{ $elegido ? 'Cambiar' : 'Asignar' }}</button>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </form>

                    {{-- Elegir profesor de una materia (lista con buscador). --}}
                    <x-modal id="asig-elegir" titulo="Asignar profesor" sub="">
                        <div class="grid gap-3" data-asig-elegir>
                            <label class="search-box vincular-busqueda">
                                <span class="sr-only">Buscar profesor</span>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                                <input type="search" autocomplete="off" spellcheck="false" placeholder="Buscar profesor…" data-asig-q>
                            </label>
                            @if (empty($docentesActivos))
                                <p class="field-hint">No hay profesores activos. Regístralos en <a class="text-azul font-semibold" href="{{ route('docentes.create') }}">Docentes</a>.</p>
                            @else
                                <ul class="vincular-lista asig-docentes" role="list">
                                    @foreach ($docentesActivos as $id => $nombre)
                                        <li>
                                            <button type="button" class="vincular-opcion pressable" data-asig-docente="{{ $id }}" data-nombre="{{ $nombre }}">
                                                @include('personas._avatar', ['nombre' => $nombre, 'foto' => null])
                                                <span class="min-w-0 flex-1 truncate text-left font-semibold">{{ $nombre }}</span>
                                                <span class="coincidencia-ir" aria-hidden="true">›</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                                <label class="check">
                                    <input type="checkbox" data-asig-todas>
                                    <span><strong class="text-ink block text-[14px]">Usar también en las demás materias sin profesor</strong>
                                        <span class="field-hint">Útil cuando un profesor da todo el grado.</span></span>
                                </label>
                                <div class="flex justify-between gap-2">
                                    <button type="button" class="btn btn-line pressable" data-asig-quitar>Dejar sin profesor</button>
                                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                                </div>
                            @endif
                        </div>
                    </x-modal>

                    {{-- Cambiar profesor de una materia asignada = relevo (el anterior queda en el historial). --}}
                    @php($relevoErr = $errors->any() && old('_modal') === 'asig-relevo')
                    <x-modal id="asig-relevo" titulo="Cambiar profesor" :sub="$relevoErr ? old('_titulo') : ''" :abrir="$relevoErr">
                        <form method="POST" action="{{ $relevoErr ? old('_accion') : '#' }}" class="form-grid" novalidate data-asig-relevo-form>
                            @csrf
                            <input type="hidden" name="_modal" value="asig-relevo">
                            <input type="hidden" name="_accion" value="{{ $relevoErr ? old('_accion') : '' }}" data-ar-accion>
                            <input type="hidden" name="_titulo" value="{{ $relevoErr ? old('_titulo') : '' }}" data-ar-titulo>
                            <x-campo.seleccion name="docente_id" label="Nuevo profesor" :opciones="$docentesActivos" :value="$relevoErr ? old('docente_id') : null" vacio="Elige" required />
                            <div class="form-grid-2">
                                <x-campo.fecha name="fecha" label="Desde" :value="$relevoErr ? old('fecha') : $inicioSugerido" required hint="El anterior termina el día antes." />
                                <x-campo.texto name="motivo" label="Motivo" :value="$relevoErr ? old('motivo') : null" maxlength="100" required placeholder="Ej.: licencia, renuncia" />
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                                <button type="submit" class="btn btn-solid pressable">Guardar cambio</button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            </div>
        @endif
    @endif
</x-layouts.app>
