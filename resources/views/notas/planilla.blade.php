@php
    $seccion = $asignacion->seccion;
    $abierto = $corte && ! $corte->cerrado;
    $etiquetaSeccion = $seccion->grado->nombre.' '.$seccion->nombre;
    $redondear = fn ($n) => \App\Servicios\Notas\CalculadoraNotas::redondear($n);
    $ids = $matriculas->modelKeys();
    // Cuántos alumnos activos tienen nota en cada evaluación.
    $calificados = fn ($e) => collect($ids)->filter(fn ($id) => isset($puntos[$id][$e->id]))->count();
    // Cada componente vale su porcentaje en puntos (acumulativo 70, examen 30). La nota es la suma de lo obtenido.
    $usados = fn ($k) => (float) $evaluaciones->where('componente_id', $k->id)->sum(fn ($e) => (float) $e->puntaje_maximo);
    $obtenidos = fn ($matriculaId, $k) => min((float) $k->porcentaje, (float) $evaluaciones->where('componente_id', $k->id)->sum(fn ($e) => (float) ($puntos[$matriculaId][$e->id] ?? 0)));
    // Errores del formulario de evaluación: se reabre la ventana con lo escrito.
    $formError = $errors->hasAny(['nombre', 'puntaje_maximo', 'componente_id', 'corte_id', 'fecha']);
@endphp
<x-layouts.app :title="$asignacion->materia->nombre" :sub="$etiquetaSeccion.' · Año '.$seccion->periodo->nombre.($corte ? ' · Corte '.$corte->numero : '')" section="notas">
    <x-slot:actions>
        <a href="{{ route('notas.index') }}" class="btn btn-line pressable">← Mis clases</a>
    </x-slot:actions>

    @if ($cortes->isEmpty())
        <div class="card empty">
            <strong>El año aún no tiene cortes</strong>
            El administrador debe crear los semestres y cortes de {{ $seccion->periodo->nombre }}.
        </div>
    @else
        <nav class="seg mb-4 overflow-x-auto" aria-label="Cortes">
            @foreach ($cortes as $c)
                <a href="{{ route('notas.planilla', [$asignacion, 'corte' => $c->id]) }}" @class(['seg-btn', 'on' => $c->id === $corte->id])
                   @if ($c->id === $corte->id) aria-current="page" @endif>
                    Corte {{ $c->numero }}@if ($c->cerrado) <span class="sr-only">(cerrado)</span><svg class="inline -mt-0.5" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>@endif
                </a>
            @endforeach
        </nav>

        @unless ($abierto)
            <div class="alerta mb-4" role="note"><strong>Corte {{ $corte->numero }} cerrado.</strong> Las notas son solo de lectura. Si hay que corregir algo, pide al administrador que lo reabra.</div>
        @endunless

        @if ($componentes->isEmpty())
            <div class="card empty">
                <strong>Faltan los componentes de la nota</strong>
                El administrador debe definir los componentes de {{ $seccion->periodo->nombre }} (por ejemplo, Acumulativo 70% y Examen 30%).
            </div>
        @else
            {{-- Corte cerrado: primero lo que acumuló cada alumno, con el detalle de cada tarea y del examen. --}}
            @unless ($abierto)
                <h2 class="ev-paso"><span>✓</span> Lo que acumuló cada alumno en el corte {{ $corte->numero }}</h2>
                @if ($matriculas->isEmpty())
                    <div class="card empty mb-6">
                        <strong>No hay alumnos activos en {{ $etiquetaSeccion }}</strong>
                        Cuando se activen las matrículas de la sección, aparecerán aquí.
                    </div>
                @else
                    <div class="card mb-6">
                        <div class="tbl-box">
                            <table class="tbl ev-resultado ev-acumulado">
                                <thead>
                                    <tr>
                                        <th scope="col">Alumno</th>
                                        @foreach ($componentes as $k)
                                            <th scope="col">{{ $k->nombre }} <span class="font-normal normal-case">(de {{ cantidad($k->porcentaje) }})</span></th>
                                        @endforeach
                                        <th scope="col" class="th-num">Nota del corte <span class="font-normal normal-case">(de 100)</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($matriculas as $m)
                                        @php($nota = $notas[$m->id] ?? null)
                                        <tr>
                                            <td>
                                                <strong>{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</strong>
                                                <span class="td-sub">{{ $m->alumno->codigo }}</span>
                                            </td>
                                            @foreach ($componentes as $k)
                                                @php($deK = $evaluaciones->where('componente_id', $k->id))
                                                <td>
                                                    @if ($deK->isEmpty())
                                                        <span class="td-sub">—</span>
                                                    @else
                                                        <div class="ev-acum-total"><span class="num">{{ cantidad($obtenidos($m->id, $k)) }}</span> pts</div>
                                                        <ul class="ev-acum-lista" role="list">
                                                            @foreach ($deK as $e)
                                                                @php($p = $puntos[$m->id][$e->id] ?? null)
                                                                <li><span class="truncate">{{ $e->nombre }}</span> <span class="num">{{ $p === null ? '—' : cantidad($p) }}/{{ cantidad($e->puntaje_maximo) }}</span></li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="td-num ev-nota" title="{{ $nota === null ? '' : 'Exacta: '.number_format($nota, 2) }}">{{ $nota === null ? '—' : $redondear($nota) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="planilla-pie td-sub">Nota del corte = puntos del acumulativo + puntos del examen (máximo 100). Lo que no tuvo nota contó como 0.</p>
                    </div>
                @endif
            @endunless
            {{-- Paso 1: qué se evaluó y cuánto vale. Una lista por componente, con sus acciones a la vista. Cerrado: plegado. --}}
            @if ($abierto)
                <h2 class="ev-paso"><span>1</span> Tareas y exámenes del corte {{ $corte->numero }}</h2>
            @else
                <details class="ev-detalles">
                <summary class="ev-paso">Tareas y exámenes del corte {{ $corte->numero }}</summary>
            @endif
            @if ($evaluaciones->isEmpty())
                <p class="field-hint mb-3">Aún no hay evaluaciones en el corte {{ $corte->numero }}. Agrega cada tarea, prueba o examen con lo que vale.</p>
            @endif
            <div class="ev-grupos mb-6">
                @foreach ($componentes as $k)
                    @php($deK = $evaluaciones->where('componente_id', $k->id))
                    <section class="card ev-grupo" aria-labelledby="k-{{ $k->id }}">
                        <header class="ev-grupo-cab">
                            <div>
                                <h3 id="k-{{ $k->id }}" class="ev-grupo-titulo">{{ $k->nombre }}</h3>
                                <p class="field-hint">Hasta <strong>{{ cantidad($k->porcentaje) }} pts</strong> de los 100 del corte</p>
                            </div>
                            @php($u = $usados($k))
                            <div @class(['ev-grupo-total', 'is-completo' => $u >= (float) $k->porcentaje])>
                                <span class="num">{{ cantidad($u) }}</span> de {{ cantidad($k->porcentaje) }} pts
                                <span class="ev-barra" aria-hidden="true"><span style="width: {{ min(100, $u / max(1, (float) $k->porcentaje) * 100) }}%"></span></span>
                            </div>
                        </header>

                        @forelse ($deK as $e)
                            @php($hechos = $calificados($e))
                            <div class="ev-fila">
                                <div class="min-w-0 flex-1">
                                    <strong class="block truncate">{{ $e->nombre }}</strong>
                                    <span class="td-sub">Vale <span class="num">{{ cantidad($e->puntaje_maximo) }}</span> pts
                                        · <span @class(['text-warn' => $matriculas->isNotEmpty() && $hechos < count($ids)])>{{ $hechos }} de {{ count($ids) }} con nota</span></span>
                                </div>
                                <div class="ev-acciones">
                                    @if ($abierto)
                                        <button type="button" class="icon-btn" aria-label="Editar {{ $e->nombre }}" title="Editar"
                                                data-modal-abrir="ev-form" data-ev-editar
                                                data-accion="{{ route('notas.evaluaciones.update', $e) }}" data-nombre="{{ $e->nombre }}"
                                                data-puntaje="{{ cantidad($e->puntaje_maximo) }}" data-componente="{{ $e->componente_id }}" data-ev-dia="{{ $e->fecha?->toDateString() }}">
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        </button>
                                        <form method="POST" action="{{ route('notas.evaluaciones.destroy', $e) }}"
                                              data-swal-confirm="¿Borrar «{{ $e->nombre }}»?" data-swal-texto="{{ $hechos ? 'Se borran también sus '.$hechos.' notas. ' : '' }}No se puede deshacer." data-swal-boton="Sí, borrar" data-swal-peligro>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn ev-borrar" aria-label="Borrar {{ $e->nombre }}" title="Borrar">
                                                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="ev-vacio">Nada todavía.</p>
                        @endforelse

                        @if ($abierto)
                            @if ($u < (float) $k->porcentaje)
                                <button type="button" class="ev-agregar pressable" data-modal-abrir="ev-form" data-ev-nueva data-componente="{{ $k->id }}"
                                        data-accion="{{ route('notas.evaluaciones.store', $asignacion) }}">
                                    <span aria-hidden="true">+</span> Agregar {{ mb_strtolower($k->nombre) === 'examen' ? 'examen' : 'tarea o actividad' }}
                                    <span class="ev-quedan">quedan {{ cantidad((float) $k->porcentaje - $u) }} pts</span>
                                </button>
                            @else
                                <p class="ev-lleno">Completo: ya suma {{ cantidad($k->porcentaje) }} pts. Para agregar otra, baja lo que vale una o bórrala.</p>
                            @endif
                        @endif
                    </section>
                @endforeach
            </div>
            @unless ($abierto)
                </details>
            @endunless

            {{-- Paso 2 (solo corte abierto): las notas se ponen por alumno. Tocar a un alumno abre sus tareas y su examen. --}}
            @if ($abierto)
            <h2 class="ev-paso"><span>2</span> Notas de cada alumno</h2>
            @if ($matriculas->isEmpty())
                <div class="card empty">
                    <strong>No hay alumnos activos en {{ $etiquetaSeccion }}</strong>
                    Cuando se activen las matrículas de la sección, aparecerán aquí.
                </div>
            @else
                @if ($evaluaciones->isNotEmpty())
                    <p class="field-hint mb-3">{{ $abierto ? 'Toca a un alumno para escribir lo que sacó en cada tarea y en el examen.' : 'Toca a un alumno para ver sus notas.' }}</p>
                @endif
                <div class="card">
                    <div class="tbl-box">
                        <table class="tbl ev-resultado">
                            <thead>
                                <tr>
                                    <th scope="col">Alumno</th>
                                    @foreach ($componentes as $k)
                                        <th scope="col" class="th-num">{{ $k->nombre }} <span class="font-normal normal-case">(de {{ cantidad($k->porcentaje) }})</span></th>
                                    @endforeach
                                    <th scope="col" class="th-num">Nota del corte <span class="font-normal normal-case">(de 100)</span></th>
                                    <th scope="col"><span class="sr-only">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matriculas as $m)
                                    @php($nota = $notas[$m->id] ?? null)
                                    @php($faltan = $evaluaciones->filter(fn ($e) => ! isset($puntos[$m->id][$e->id]))->count())
                                    <tr @class(['ev-fila-alumno' => $evaluaciones->isNotEmpty()]) @if ($evaluaciones->isNotEmpty()) data-modal-abrir="alumno-{{ $m->id }}" @endif>
                                        <td>
                                            <strong>{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</strong>
                                            <span class="td-sub">{{ $m->alumno->codigo }}@if ($evaluaciones->isNotEmpty()) · @if ($faltan)<span class="text-warn">le faltan {{ $faltan }}</span>@else completo @endif @endif</span>
                                        </td>
                                        @foreach ($componentes as $k)
                                            <td class="td-num">
                                                @if ($usados($k) > 0)
                                                    <span class="num">{{ cantidad($obtenidos($m->id, $k)) }}</span> <span class="td-sub inline">pts</span>
                                                @else
                                                    <span class="td-sub inline">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="td-num ev-nota" title="{{ $nota === null ? '' : 'Exacta: '.number_format($nota, 2) }}">{{ $nota === null ? '—' : $redondear($nota) }}</td>
                                        <td class="text-right">
                                            @if ($evaluaciones->isNotEmpty())
                                                <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="alumno-{{ $m->id }}">{{ $abierto ? 'Poner notas' : 'Ver' }}</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="planilla-pie td-sub">Nota del corte = puntos del acumulativo + puntos del examen (máximo 100). Lo que no tiene nota cuenta como 0.</p>
                </div>
            @endif

            {{-- Ventana de cada alumno: sus tareas y su examen del corte, con el total que lleva. Cada nota se guarda al salir. --}}
            @foreach ($matriculas as $m)
                @continue($evaluaciones->isEmpty())
                <x-modal :id="'alumno-'.$m->id" :titulo="$m->alumno->apellidos.', '.$m->alumno->nombres" :sub="'Corte '.$corte->numero.' · '.$asignacion->materia->nombre">
                    <div data-planilla @unless ($abierto) data-solo-lectura @endunless>
                        <div class="ev-alumnos">
                            @foreach ($componentes as $k)
                                @php($deK = $evaluaciones->where('componente_id', $k->id))
                                @continue($deK->isEmpty())
                                <div class="ev-bloque" data-componente="{{ $k->id }}" data-tope="{{ (float) $k->porcentaje }}">
                                    <div class="ev-bloque-cab">
                                        <strong>{{ $k->nombre }}</strong>
                                        <span>lleva <span class="num" data-total-componente>{{ cantidad($obtenidos($m->id, $k)) }}</span> de {{ cantidad($k->porcentaje) }} pts</span>
                                    </div>
                                    @foreach ($deK as $e)
                                        @php($p = $puntos[$m->id][$e->id] ?? null)
                                        <div class="ev-alumno" data-celda>
                                            <label for="c-{{ $e->id }}-{{ $m->id }}" class="min-w-0 flex-1">
                                                <span class="block truncate font-semibold text-ink">{{ $e->nombre }}</span>
                                                @if ($e->fecha)<span class="td-sub">{{ fecha_corta($e->fecha) }}</span>@endif
                                            </label>
                                            <span class="planilla-celda ev-celda">
                                                <input id="c-{{ $e->id }}-{{ $m->id }}" class="input planilla-input num" type="text" inputmode="decimal" autocomplete="off" enterkeyhint="next"
                                                       value="{{ $p === null ? '' : cantidad($p) }}" data-valor="{{ $p === null ? '' : cantidad($p) }}"
                                                       data-url="{{ route('notas.calificar', $e) }}" data-matricula="{{ $m->id }}" data-max="{{ (float) $e->puntaje_maximo }}"
                                                       placeholder="—" @disabled(! $abierto)>
                                                <span class="ev-de">de {{ cantidad($e->puntaje_maximo) }}</span>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        <div class="ev-total">
                            <span>Nota del corte</span>
                            <strong class="num" data-total-nota>{{ ($notas[$m->id] ?? null) === null ? '—' : $redondear($notas[$m->id]) }}</strong>
                        </div>
                        <p class="field-hint mt-2">{{ $abierto ? 'Escribe lo que sacó; se guarda solo. Enter pasa a la siguiente. Deja vacío lo que aún no calificas.' : 'Corte cerrado: solo lectura.' }}</p>
                        <div class="mt-4 flex justify-end">
                            <button type="button" class="btn btn-solid pressable" data-modal-cerrar>Listo</button>
                        </div>
                    </div>
                </x-modal>
            @endforeach

            @endif

            {{-- Ventana Agregar / Editar evaluación: nombre, a qué parte suma y cuánto vale. --}}
            @if ($abierto)
                <x-modal id="ev-form" :titulo="old('_ev_titulo', 'Agregar evaluación')" sub="Lo que vale; las notas se ponen después." :abrir="$formError">
                    <form method="POST" action="{{ old('_ev_accion', route('notas.evaluaciones.store', $asignacion)) }}" class="grid gap-4" novalidate data-ev-form>
                        @csrf
                        <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}" data-ev-metodo>
                        <input type="hidden" name="_ev_accion" value="{{ old('_ev_accion', route('notas.evaluaciones.store', $asignacion)) }}">
                        <input type="hidden" name="_ev_titulo" value="{{ old('_ev_titulo', 'Agregar evaluación') }}">
                        <input type="hidden" name="corte_id" value="{{ $corte->id }}">
                        <input type="hidden" name="fecha" value="{{ old('fecha') }}" data-ev-fecha>

                        <x-campo.texto name="nombre" label="Nombre" maxlength="100" required autocomplete="off" placeholder="Ej.: Tarea 1, Prueba corta, Examen" />

                        <fieldset class="field">
                            <legend class="field-label mb-1.5">Suma a</legend>
                            <div class="ev-partes">
                                @foreach ($componentes as $k)
                                    <label class="ev-parte">
                                        <input type="radio" name="componente_id" value="{{ $k->id }}" data-quedan="{{ (float) $k->porcentaje - $usados($k) }}" data-nombre="{{ $k->nombre }}" data-tope="{{ cantidad($k->porcentaje) }}"
                                               @checked((string) old('componente_id', $componentes->first()->id) === (string) $k->id)>
                                        <strong>{{ $k->nombre }}</strong>
                                        <span>hasta {{ cantidad($k->porcentaje) }} pts</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('componente_id')<span class="field-error">{{ $message }}</span>@enderror
                        </fieldset>

                        @php($errPts = $errors->first('puntaje_maximo'))
                        <div class="field">
                            <label class="field-label" for="f-puntaje_maximo">¿Cuántos puntos vale? <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="ev-puntos @if ($errPts) is-error @endif">
                                <input id="f-puntaje_maximo" name="puntaje_maximo" value="{{ old('puntaje_maximo') }}" inputmode="decimal" autocomplete="off" placeholder="Ej.: 20" required
                                       @if ($errPts) aria-invalid="true" aria-describedby="f-puntaje_maximo-error" @endif>
                                <span aria-hidden="true">pts</span>
                            </div>
                            @if ($errPts)<span class="field-error" id="f-puntaje_maximo-error">{{ $errPts }}</span>@else<span class="field-hint" data-ev-quedan></span>@endif
                            @error('corte_id')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                            <button type="submit" class="btn btn-solid pressable">Guardar</button>
                        </div>
                    </form>
                </x-modal>
            @endif
        @endif
    @endif
</x-layouts.app>
