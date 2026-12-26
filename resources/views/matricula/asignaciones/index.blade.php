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
                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-relevo" data-asig-relevo
                                    data-accion="{{ route('asignaciones.guia.relevar', $guia) }}" data-materia="Docente guía" data-actual="{{ $guia->docente_id }}"
                                    data-sugerida="{{ \App\Http\Controllers\Matricula\AsignacionController::inicioSugerido($periodo, $guia->fecha_inicio->copy()->addDay()) }}">Relevo</button>
                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-cerrar" data-asig-cerrar
                                    data-accion="{{ route('asignaciones.guia.cerrar.store', $guia) }}" data-titulo="Docente guía · {{ $guia->docente->nombres }} {{ $guia->docente->apellidos }}"
                                    data-sugerida="{{ now()->max($guia->fecha_inicio)->toDateString() }}" data-que="La sección">Cerrar</button>
                        @else
                            <a href="{{ route('asignaciones.guia', ['seccion' => $seccion->id]) }}" class="btn btn-solid btn-sm pressable">Asignar guía</a>
                        @endif
                    </div>
                </div>
                <p class="field-hint mt-2">Ser guía no da permiso para poner notas de otras materias.</p>
            </section>

            {{-- Relevo (materia o guía): nuevo profesor, desde y motivo. El anterior queda en el historial. --}}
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

            {{-- Cerrar (materia o guía): termina sin reemplazo. Desde el día siguiente queda sin profesor. --}}
            @php($cerrarErr = $errors->any() && old('_modal') === 'asig-cerrar')
            <x-modal id="asig-cerrar" titulo="Cerrar asignación" :sub="$cerrarErr ? old('_titulo') : ''" :abrir="$cerrarErr">
                <form method="POST" action="{{ $cerrarErr ? old('_accion') : '#' }}" class="form-grid" novalidate data-asig-cerrar-form
                      data-swal-confirm="¿Cerrar esta asignación?" data-swal-texto="Desde el día siguiente quedará sin profesor. El historial y las notas se conservan." data-swal-boton="Sí, cerrar" data-swal-peligro>
                    @csrf
                    <input type="hidden" name="_modal" value="asig-cerrar">
                    <input type="hidden" name="_accion" value="{{ $cerrarErr ? old('_accion') : '' }}" data-ac-accion>
                    <input type="hidden" name="_titulo" value="{{ $cerrarErr ? old('_titulo') : '' }}" data-ac-titulo>
                    <p class="field-hint" data-ac-texto>Termina sin reemplazo: desde el día siguiente queda sin profesor. Si alguien lo reemplaza, usa «Cambiar».</p>
                    <div class="form-grid-2">
                        <x-campo.fecha name="fecha_fin" label="Último día" :value="$cerrarErr ? old('fecha_fin') : now()->toDateString()" required />
                        <x-campo.texto name="motivo_fin" label="Motivo" :value="$cerrarErr ? old('motivo_fin') : null" maxlength="100" required placeholder="Ej.: licencia, retiro voluntario" />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                        <button type="submit" class="btn btn-solid pressable">Cerrar asignación</button>
                    </div>
                </form>
            </x-modal>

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
                    @php($marcadas = array_map('strval', (array) old('materias', [])))
                    {{--
                        Asignar: marcar una o varias materias sin profesor y "Asignar profesor", o el botón "Asignar" de una fila.
                        La ventana muestra la lista de profesores; al tocar uno se guarda (AsignarLoteRequest).
                    --}}
                    <form method="POST" action="{{ route('asignaciones.lote') }}" novalidate data-asig-lote>
                        @csrf
                        <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
                        <input type="hidden" name="solo" value="" data-asig-solo>
                        @if ($pendientes->isNotEmpty())
                            <div class="asig-barra">
                                <label class="asig-check">
                                    <input type="checkbox" data-asig-todas aria-label="Seleccionar todas las materias sin profesor">
                                    <span class="td-sub" data-asig-cuenta>Seleccionar todas ({{ $pendientes->count() }} sin profesor)</span>
                                </label>
                                <button type="button" class="btn btn-solid pressable" data-modal-abrir="asig-elegir" data-asig-varias disabled>Asignar profesor</button>
                            </div>
                            @error('docentes')<div class="alerta mx-4 my-3" role="alert">{{ $message }}</div>@enderror
                            @error('fecha_inicio')<div class="alerta mx-4 my-3" role="alert">{{ $message }}</div>@enderror
                        @endif
                        <ul class="mat-lista" role="list" aria-label="Materias de {{ $nombreSeccion }}">
                            @foreach ($plan as $materia)
                                @php($a = $actuales->get($materia->id))
                                <li class="mat-materia asig-fila">
                                    @if ($pendientes->isNotEmpty())
                                        <span class="asig-check">
                                            @unless ($a)
                                                <input type="checkbox" name="materias[]" value="{{ $materia->id }}" data-asig-materia data-nombre="{{ $materia->nombre }}"
                                                       @checked(in_array((string) $materia->id, $marcadas, true)) aria-label="Seleccionar {{ $materia->nombre }}">
                                            @endunless
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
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
                                            <span class="td-sub text-warn font-semibold">Sin profesor</span>
                                        @endif
                                    </div>
                                    <div class="mat-acciones">
                                        @if ($a)
                                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-relevo" data-asig-relevo
                                                    data-accion="{{ route('asignaciones.relevar', $a) }}" data-materia="{{ $materia->nombre }}" data-actual="{{ $a->docente_id }}"
                                                    data-sugerida="{{ \App\Http\Controllers\Matricula\AsignacionController::inicioSugerido($periodo, $a->fecha_inicio->copy()->addDay()) }}"
                                                    aria-label="Cambiar profesor de {{ $materia->nombre }}">Cambiar</button>
                                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-cerrar" data-asig-cerrar
                                                    data-accion="{{ route('asignaciones.cerrar.store', $a) }}" data-titulo="{{ $materia->nombre }} · {{ $a->docente->nombres }} {{ $a->docente->apellidos }}"
                                                    data-sugerida="{{ now()->max($a->fecha_inicio)->toDateString() }}" data-que="La materia"
                                                    aria-label="Cerrar asignación de {{ $materia->nombre }}">Cerrar</button>
                                        @else
                                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="asig-elegir" data-asig-una="{{ $materia->id }}" data-materia="{{ $materia->nombre }}"
                                                    aria-label="Asignar profesor a {{ $materia->nombre }}">Asignar</button>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Lista de profesores: tocar uno guarda. --}}
                        <x-modal id="asig-elegir" titulo="Asignar profesor" sub="">
                            <div class="grid gap-3" data-asig-elegir>
                                <x-campo.fecha name="fecha_inicio" label="Desde" :value="old('fecha_inicio', $inicioSugerido)" required />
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
                                                <button type="submit" name="docente_id" value="{{ $id }}" class="vincular-opcion pressable" data-nombre="{{ $nombre }}">
                                                    @include('personas._avatar', ['nombre' => $nombre, 'foto' => null])
                                                    <span class="min-w-0 flex-1 truncate text-left font-semibold">{{ $nombre }}</span>
                                                    <span class="coincidencia-ir" aria-hidden="true">›</span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="flex justify-end">
                                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                                </div>
                            </div>
                        </x-modal>
                    </form>

                @endif
            </div>
        @endif
    @endif
</x-layouts.app>
