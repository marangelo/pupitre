@php
    $etiqueta = $seccion ? $seccion->grado->nombre.' '.$seccion->nombre : null;
@endphp
<x-layouts.app title="Asistencia" :sub="$seccion ? $etiqueta.' · Año '.$seccion->periodo->nombre.($corte ? ' · Corte '.$corte->numero : '') : 'Totales de asistencia por corte de tu sección guía'" section="asistencias">
    <x-supuesto class="mb-3">la asistencia la ingresa el docente guía de la sección: un registro por alumno y corte, con los totales de su control físico. Con el corte cerrado ya no se cambia.</x-supuesto>

    @if ($guias->isEmpty())
        <div class="card empty">
            <strong>No eres docente guía de ninguna sección</strong>
            La asistencia la ingresa el docente guía. Si te corresponde, pide al administrador que te asigne como guía.
        </div>
    @else
        @if ($guias->count() > 1)
            <nav class="chips mb-3" aria-label="Secciones">
                @foreach ($guias as $g)
                    <a href="{{ route('asistencias.index', ['seccion' => $g->seccion_id]) }}" @class(['chip pressable', 'on' => (int) $g->seccion_id === (int) $seccion->id])
                       @if ((int) $g->seccion_id === (int) $seccion->id) aria-current="page" @endif>{{ $g->seccion->grado->nombre }} {{ $g->seccion->nombre }}</a>
                @endforeach
            </nav>
        @endif

        @if ($cortes->isEmpty())
            <div class="card empty">
                <strong>El año aún no tiene cortes</strong>
                El administrador debe crear los semestres y cortes de {{ $seccion->periodo->nombre }}.
            </div>
        @else
            <nav class="seg mb-3 overflow-x-auto" aria-label="Cortes">
                @foreach ($cortes as $c)
                    <a href="{{ route('asistencias.index', ['seccion' => $seccion->id, 'corte' => $c->id]) }}" @class(['seg-btn', 'on' => $c->id === $corte->id])
                       @if ($c->id === $corte->id) aria-current="page" @endif>Corte {{ $c->numero }}@if ($c->cerrado) <span class="sr-only">(cerrado)</span><svg class="inline -mt-0.5" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>@endif</a>
                @endforeach
            </nav>

            @if ($bloqueado)
                <div class="alerta mb-3" role="note"><strong>Corte {{ $corte->numero }} cerrado.</strong> La asistencia es solo de lectura.</div>
            @endif

            @if ($errors->any())
                <div class="alerta alerta-error mb-3" role="alert">
                    <strong>Revisa la asistencia.</strong>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if ($matriculas->isEmpty())
                <div class="card empty">
                    <strong>No hay alumnos activos en {{ $etiqueta }}</strong>
                    Cuando se activen las matrículas de la sección, aparecerán aquí.
                </div>
            @else
                <form method="POST" action="{{ route('asistencias.guardar', [$seccion, $corte]) }}" class="card asistencia" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="tbl-box">
                        <table class="tbl asistencia-tbl">
                            <thead>
                                <tr>
                                    <th scope="col">Alumno</th>
                                    <th scope="col" class="th-num">% asistencia</th>
                                    <th scope="col" class="th-num">% puntualidad</th>
                                    <th scope="col" class="th-num">Inasistencias</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matriculas as $m)
                                    @php
                                        $r = $registros->get($m->id);
                                        $campo = fn (string $k, $actual) => old("filas.{$m->id}.{$k}", $actual === null ? '' : cantidad($actual));
                                        $nombre = $m->alumno->nombres.' '.$m->alumno->apellidos;
                                        $columnas = [
                                            'asistencia' => [$r?->porcentaje_asistencia, '% asistencia', 'decimal'],
                                            'puntualidad' => [$r?->porcentaje_puntualidad, '% puntualidad', 'decimal'],
                                            'inasistencias' => [$r?->inasistencias, 'Inasistencias', 'numeric'],
                                        ];
                                    @endphp
                                    <tr>
                                        <th scope="row">
                                            <span class="planilla-nombre">{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</span>
                                            <span class="td-sub">{{ $m->alumno->codigo }}</span>
                                        </th>
                                        @foreach ($columnas as $k => [$actual, $texto, $modo])
                                            @php($err = $errors->first("filas.{$m->id}.{$k}"))
                                            <td class="asistencia-celda" data-etiqueta="{{ $texto }}">
                                                <label>
                                                    <span class="sr-only">{{ $texto }} de {{ $nombre }}</span>
                                                    <input class="input num asistencia-input" name="filas[{{ $m->id }}][{{ $k }}]" value="{{ $campo($k, $actual) }}"
                                                           inputmode="{{ $modo }}" autocomplete="off" placeholder="—" @disabled($bloqueado)
                                                           @if ($err) aria-invalid="true" title="{{ $err }}" @endif>
                                                </label>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @unless ($bloqueado)
                        <div class="asistencia-pie">
                            <span class="td-sub">Porcentajes de 0 a 100. Deja la fila vacía si aún no la tienes.</span>
                            <button type="submit" class="btn btn-solid pressable">Guardar asistencia</button>
                        </div>
                    @endunless
                </form>
            @endif
        @endif
    @endif
</x-layouts.app>
