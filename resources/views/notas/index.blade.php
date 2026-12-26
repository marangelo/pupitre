<x-layouts.app title="Mis clases" sub="Tus clases con la forma del boletín. Toca un corte para poner o ver las notas" section="notas">
    @if ($sinExpediente)
        <div class="card empty">
            <strong>Tu cuenta no está vinculada a un docente</strong>
            Pide al administrador que la vincule con tu expediente para ver tus clases.
        </div>
    @elseif ($secciones->isEmpty())
        <div class="card empty">
            <strong>Aún no tienes clases asignadas</strong>
            Cuando el administrador te asigne una materia en una sección, aparecerá aquí.
        </div>
    @else
        {{-- Una tarjeta por sección con la forma del boletín: sus clases × C1, C2, Sem I, C3, C4, Sem II, Final.
             Cada número es el promedio de los alumnos activos de la sección; semestre y final se redondean solo al mostrarlos. --}}
        @php $ver = fn (?float $n) => $n === null ? null : \App\Servicios\Notas\CalculadoraNotas::redondear($n); @endphp
        <div class="boletines">
            @foreach ($secciones as $seccionId => $asignaciones)
                @php
                    $seccion = $asignaciones->first()->seccion;
                    $cortesAnio = $cortes->get($seccion->periodo_id, collect())->keyBy('numero');
                @endphp
                <article class="boletin card" aria-labelledby="sec-{{ $seccionId }}">
                    <header class="boletin-head mis-clases-cab">
                        <div class="min-w-0">
                            <h2 id="sec-{{ $seccionId }}" class="boletin-titulo">{{ $seccion->grado->nombre }} {{ $seccion->nombre }}</h2>
                            <p class="td-sub">Año lectivo {{ $seccion->periodo->nombre }} · {{ $asignaciones->count() }} {{ $asignaciones->count() === 1 ? 'clase' : 'clases' }}</p>
                        </div>
                        @if (in_array((int) $seccionId, $guias, true))
                            <a href="{{ route('asistencias.index', ['seccion' => $seccionId]) }}" class="btn btn-line btn-sm pressable">
                                <span class="tag tag-info">Guía</span> Asistencia
                            </a>
                        @endif
                    </header>

                    @if ($cortesAnio->isEmpty())
                        <p class="td-sub p-4">El año aún no tiene cortes.</p>
                    @else
                        <div class="tbl-box">
                            <table class="tbl boletin-tbl mis-clases-tbl">
                                <thead>
                                    <tr>
                                        <th scope="col" class="boletin-clase">Clase</th>
                                        @foreach ([['c', 1], ['c', 2], ['s', 1], ['c', 3], ['c', 4], ['s', 2]] as [$tipo, $n])
                                            @if ($tipo === 'c')
                                                <th scope="col" class="th-num">C{{ $n }}@if ($cortesAnio->get($n)?->cerrado)<svg class="mis-clases-candado" viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-label="cerrado"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>@endif</th>
                                            @else
                                                <th scope="col" class="th-num boletin-sem">Sem. {{ $n === 1 ? 'I' : 'II' }}</th>
                                            @endif
                                        @endforeach
                                        <th scope="col" class="th-num boletin-final">Final</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($asignaciones as $a)
                                        @php
                                            $prom = [];
                                            foreach ([1, 2, 3, 4] as $n) {
                                                $c = $cortesAnio->get($n);
                                                $prom[$n] = $c ? ($promedios["{$a->seccion_id}-{$a->materia_id}-{$c->id}"] ?? null) : null;
                                            }
                                            $sem = fn (int $s) => $prom[$s * 2 - 1] === null || $prom[$s * 2] === null ? null : ($prom[$s * 2 - 1] + $prom[$s * 2]) / 2;
                                            $final = in_array(null, $prom, true) ? null : array_sum($prom) / 4;
                                        @endphp
                                        <tr>
                                            <th scope="row" class="boletin-clase">
                                                <a href="{{ route('notas.planilla', $a) }}" class="mis-clases-materia">{{ $a->materia->nombre }}</a>
                                            </th>
                                            @foreach ([['c', 1], ['c', 2], ['s', 1], ['c', 3], ['c', 4], ['s', 2]] as [$tipo, $n])
                                                @if ($tipo === 'c')
                                                    @php
                                                        $c = $cortesAnio->get($n);
                                                        $ev = $c ? ($conteos["{$a->seccion_id}-{$a->materia_id}-{$c->id}"] ?? 0) : 0;
                                                        $v = $ver($prom[$n]);
                                                    @endphp
                                                    <td class="td-num">
                                                        @if ($c)
                                                            <a href="{{ route('notas.planilla', [$a, 'corte' => $c->id]) }}" @class(['mis-clases-nota pressable', 'boletin-bajo' => $v !== null && $v < $seccion->periodo->nota_minima])
                                                               title="{{ $ev ? 'Promedio de la sección · '.$ev.' '.($ev === 1 ? 'evaluación' : 'evaluaciones') : 'Sin evaluaciones' }}{{ $c->cerrado ? ' · cerrado' : '' }}">{{ $v ?? '—' }}</a>
                                                        @endif
                                                    </td>
                                                @else
                                                    @php $v = $ver($sem($n)); @endphp
                                                    <td @class(['td-num boletin-sem', 'boletin-bajo' => $v !== null && $v < $seccion->periodo->nota_minima])>{{ $v }}</td>
                                                @endif
                                            @endforeach
                                            @php $v = $ver($final); @endphp
                                            <td @class(['td-num boletin-final', 'boletin-bajo' => $v !== null && $v < $seccion->periodo->nota_minima])>{{ $v }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="td-sub mt-3">Cada número es el promedio de los alumnos de la sección. Toca un corte para abrir su planilla; con el candado, el corte está cerrado (solo lectura).</p>
    @endif
</x-layouts.app>
