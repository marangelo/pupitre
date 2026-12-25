@php
    $seccion = $asignacion->seccion;
    $abierto = $corte && ! $corte->cerrado;
    $etiquetaSeccion = $seccion->grado->nombre.' '.$seccion->nombre;
@endphp
<x-layouts.app :title="$asignacion->materia->nombre" :sub="$etiquetaSeccion.' · Año '.$seccion->periodo->nombre.($corte ? ' · Corte '.$corte->numero : '')" section="notas">
    <x-slot:actions>
        <a href="{{ route('notas.index') }}" class="btn btn-line pressable">← Mis clases</a>
        @if ($abierto && $componentes->isNotEmpty())
            <a href="{{ route('notas.evaluaciones.create', [$asignacion, 'corte' => $corte->id]) }}" class="btn btn-solid pressable">Nueva evaluación</a>
        @endif
    </x-slot:actions>

    @if ($cortes->isEmpty())
        <div class="card empty">
            <strong>El año aún no tiene cortes</strong>
            El administrador debe crear los semestres y cortes de {{ $seccion->periodo->nombre }}.
        </div>
    @else
        <nav class="seg mb-3 overflow-x-auto" aria-label="Cortes">
            @foreach ($cortes as $c)
                <a href="{{ route('notas.planilla', [$asignacion, 'corte' => $c->id]) }}" @class(['seg-btn', 'on' => $c->id === $corte->id])
                   @if ($c->id === $corte->id) aria-current="page" @endif>
                    Corte {{ $c->numero }}@if ($c->cerrado) <span class="sr-only">(cerrado)</span><svg class="inline -mt-0.5" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>@endif
                </a>
            @endforeach
        </nav>

        @unless ($abierto)
            <div class="alerta mb-3" role="note"><strong>Corte {{ $corte->numero }} cerrado.</strong> Las notas son solo de lectura. Si hay que corregir algo, pide al administrador que lo reabra.</div>
        @endunless

        @if ($componentes->isEmpty())
            <div class="card empty">
                <strong>Faltan los componentes de la nota</strong>
                El administrador debe definir los componentes de {{ $seccion->periodo->nombre }} (por ejemplo, Acumulativo 70% y Examen 30%).
            </div>
        @else
            {{-- Resumen por componente: cuánto vale y cuántos puntos posibles lleva en este corte. --}}
            <div class="planilla-resumen mb-3">
                @foreach ($componentes as $k)
                    @php($deK = $evaluaciones->where('componente_id', $k->id))
                    <div class="kpi">
                        <div class="kpi-label">{{ $k->nombre }} · {{ cantidad($k->porcentaje) }}%</div>
                        <div class="kpi-value">{{ cantidad($deK->sum(fn ($e) => (float) $e->puntaje_maximo)) }} <span class="kpi-sub">pts</span></div>
                        <div class="kpi-sub">{{ $deK->count() }} {{ $deK->count() === 1 ? 'evaluación' : 'evaluaciones' }}</div>
                    </div>
                @endforeach
            </div>

            <details class="card card-pad mb-3 planilla-ayuda">
                <summary class="font-semibold">¿Cómo se calcula la nota del corte?</summary>
                <p class="mt-2">Por cada componente: puntos obtenidos ÷ puntos posibles × porcentaje, y se suman. Una evaluación sin nota cuenta como 0.</p>
                <p class="mt-2"><strong>Acumulativo con el total:</strong> si llevas el acumulativo en tu cuaderno, crea una sola evaluación «Acumulativo» de 100 puntos y escribe el total de cada alumno.
                    @if ($abierto)
                        <a class="text-azul font-semibold" href="{{ route('notas.evaluaciones.create', [$asignacion, 'corte' => $corte->id, 'plantilla' => 'acumulativo']) }}">Crear «Acumulativo» con el total</a>
                    @endif
                </p>
            </details>

            @if ($evaluaciones->isEmpty())
                <div class="card empty">
                    <strong>Aún no hay evaluaciones en el corte {{ $corte->numero }}</strong>
                    @if ($abierto)
                        Crea las tareas y el examen, o un solo «Acumulativo» con el total.
                        <span class="mt-3 flex flex-wrap justify-center gap-2">
                            <a href="{{ route('notas.evaluaciones.create', [$asignacion, 'corte' => $corte->id]) }}" class="btn btn-solid pressable">Nueva evaluación</a>
                            <a href="{{ route('notas.evaluaciones.create', [$asignacion, 'corte' => $corte->id, 'plantilla' => 'acumulativo']) }}" class="btn btn-line pressable">Acumulativo con el total</a>
                        </span>
                    @endif
                </div>
            @elseif ($matriculas->isEmpty())
                <div class="card empty">
                    <strong>No hay alumnos activos en {{ $etiquetaSeccion }}</strong>
                    Cuando se activen las matrículas de la sección, aparecerán aquí.
                </div>
            @else
                <div class="card" data-planilla @unless ($abierto) data-solo-lectura @endunless>
                    {{-- En el teléfono se ve una evaluación a la vez: se elige aquí. --}}
                    <div class="planilla-selector" role="group" aria-label="Evaluación a mostrar">
                        @foreach ($evaluaciones as $i => $e)
                            <button type="button" @class(['chip', 'on' => $loop->first]) data-eval-tab="{{ $e->id }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                {{ $e->nombre }} <span class="num opacity-70">/{{ cantidad($e->puntaje_maximo) }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="tbl-box">
                        <table class="tbl planilla">
                            <thead>
                                <tr>
                                    <th scope="col" class="planilla-alumno">Alumno</th>
                                    @foreach ($evaluaciones as $e)
                                        <th scope="col" @class(['planilla-col', 'col-on' => $loop->first]) data-col="{{ $e->id }}">
                                            <span class="planilla-eval">
                                                @if ($abierto)
                                                    <a href="{{ route('notas.evaluaciones.edit', $e) }}" class="planilla-eval-nombre" title="Editar {{ $e->nombre }}">{{ $e->nombre }}</a>
                                                @else
                                                    <span class="planilla-eval-nombre">{{ $e->nombre }}</span>
                                                @endif
                                                <span class="td-sub">{{ $e->componente->nombre }} · <span class="num">/{{ cantidad($e->puntaje_maximo) }}</span>@if ($e->fecha) · {{ fecha_corta($e->fecha) }}@endif</span>
                                            </span>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="th-num planilla-nota">Nota del corte</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matriculas as $m)
                                    @php($nota = $notas[$m->id] ?? null)
                                    <tr>
                                        <th scope="row" class="planilla-alumno">
                                            <span class="planilla-nombre">{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</span>
                                            <span class="td-sub">{{ $m->alumno->codigo }}</span>
                                        </th>
                                        @foreach ($evaluaciones as $e)
                                            @php($p = $puntos[$m->id][$e->id] ?? null)
                                            <td @class(['planilla-col', 'col-on' => $loop->first]) data-col="{{ $e->id }}">
                                                <label class="planilla-celda">
                                                    <span class="sr-only">{{ $e->nombre }} de {{ $m->alumno->nombres }} {{ $m->alumno->apellidos }} (máximo {{ cantidad($e->puntaje_maximo) }})</span>
                                                    <input class="input planilla-input num" type="text" inputmode="decimal" autocomplete="off" enterkeyhint="next"
                                                           value="{{ $p === null ? '' : cantidad($p) }}" data-valor="{{ $p === null ? '' : cantidad($p) }}"
                                                           data-url="{{ route('notas.calificar', $e) }}" data-matricula="{{ $m->id }}" data-max="{{ (float) $e->puntaje_maximo }}"
                                                           placeholder="—" @disabled(! $abierto)>
                                                </label>
                                            </td>
                                        @endforeach
                                        <td class="td-num planilla-nota" data-nota-corte="{{ $m->id }}" title="{{ $nota === null ? '' : 'Exacta: '.number_format($nota, 2) }}">
                                            {{ $nota === null ? '—' : \App\Servicios\Notas\CalculadoraNotas::redondear($nota) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="planilla-pie td-sub">
                        @if ($abierto)
                            Cada nota se guarda sola al salir de la celda (Enter pasa al siguiente alumno). Deja la celda vacía si aún no la calificas.
                        @else
                            Corte cerrado: solo lectura.
                        @endif
                    </p>
                </div>
            @endif
        @endif
    @endif
</x-layouts.app>
