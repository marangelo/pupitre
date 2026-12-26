{{--
    Boletín para la familia. Teléfono: una fila por materia con la nota grande y el nivel; al tocarla
    se ven los cortes. Escritorio e impresión: la tabla completa del boletín del colegio.
--}}
@php
    $nombre = trim($hijo->nombres.' '.$hijo->apellidos);
    $bajo = fn (?int $n) => $n !== null && $n < $boletin->notaMinima;
    $partes = [[1, 'Corte 1'], [2, 'Corte 2'], ['s1', 'Semestre I'], [3, 'Corte 3'], [4, 'Corte 4'], ['s2', 'Semestre II']];
@endphp
<x-layouts.app title="Boletín" :sub="$nombre.' · '.trim($matricula->grado.' '.$matricula->seccion).' · Año '.$matricula->periodo" section="portal">
    <x-slot:actions>
        <a href="{{ route('portal.index', ['hijo' => $hijo->id]) }}" class="btn btn-line pressable no-print">← Mis hijos</a>
        @if ($boletin->tieneNotas())
            <button type="button" class="btn btn-solid pressable no-print" data-portal-imprimir>Imprimir</button>
        @endif
    </x-slot:actions>

    @if ($hijo->matriculas->count() > 1)
        <nav class="portal-anios no-print" aria-label="Año lectivo">
            @foreach ($hijo->matriculas as $otra)
                <a href="{{ route('portal.boletin', $otra->id) }}" class="chip pressable {{ $otra->id === $matricula->id ? 'on' : '' }}"
                   @if ($otra->id === $matricula->id) aria-current="page" @endif>{{ $otra->periodo }}</a>
            @endforeach
        </nav>
    @endif

    @if ($boletin->soloCerrados)
        <x-supuesto class="mb-4 no-print">solo ves las notas de los cortes que el colegio ya cerró. Las del corte en curso aparecen cuando se cierre.</x-supuesto>
    @endif

    @unless ($boletin->tieneNotas())
        <div class="card">
            <div class="empty">
                <strong>Aún no hay notas para mostrar en {{ $matricula->periodo }}</strong>
                @if ($boletin->soloCerrados)
                    Aparecerán aquí cuando el colegio cierre el primer corte.
                @else
                    Aparecerán aquí cuando los docentes registren las primeras evaluaciones.
                @endif
            </div>
        </div>
    @else
        {{-- Teléfono --}}
        <section class="portal-movil" aria-label="Notas por materia">
            <ul class="card portal-materias">
                @foreach ($boletin->filas as $f)
                    @php
                        $final = $f->finalRedondeado();
                        $parcial = $f->promedioParcial();
                        $nota = $final ?? ($parcial === null ? null : \App\Servicios\Notas\CalculadoraNotas::redondear($parcial));
                        $nivel = \App\Servicios\Notas\CalculadoraNotas::nivelPara($niveles[$f->materiaId] ?? [], $nota);
                        $conNota = count(array_filter($f->cortes, fn ($n) => $n !== null));
                    @endphp
                    <li>
                        <details class="portal-materia">
                            <summary class="portal-materia-fila">
                                <span class="portal-materia-texto">
                                    <span class="portal-materia-nombre">{{ $f->materia }}</span>
                                    <span class="portal-materia-sub">
                                        @if ($final !== null)
                                            Nota final
                                        @elseif ($nota !== null)
                                            A la fecha · {{ $conNota }} {{ $conNota === 1 ? 'corte' : 'cortes' }}
                                        @else
                                            Sin notas todavía
                                        @endif
                                    </span>
                                </span>
                                @include('portal._nivel', ['nivel' => $nivel])
                                <span @class(['portal-materia-nota num', 'portal-bajo' => $bajo($nota)])>{{ $nota ?? '—' }}</span>
                                <svg class="portal-materia-flecha" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </summary>
                            <dl class="portal-cortes">
                                @foreach ($partes as [$clave, $texto])
                                    @php
                                        $esSem = is_string($clave);
                                        $v = $esSem ? $f->semestreRedondeado((int) substr($clave, 1)) : $f->corteRedondeado($clave);
                                        $pendiente = ! $esSem && ! $boletin->incluyeCorte($clave);
                                    @endphp
                                    <div @class(['portal-corte', 'portal-corte-sem' => $esSem])>
                                        <dt>{{ $texto }}</dt>
                                        <dd @class(['num', 'portal-bajo' => $bajo($v)])>
                                            @if ($v !== null)
                                                {{ $v }}
                                            @else
                                                <span class="portal-corte-vacio">{{ $pendiente ? 'Pendiente' : '—' }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>
                    </li>
                @endforeach
            </ul>

            <h2 class="portal-h2">Asistencia</h2>
            <div class="portal-asistencia">
                @foreach ([1, 2, 3, 4] as $n)
                    @php $a = $boletin->asistencias[$n] ?? null; @endphp
                    <div class="card portal-asistencia-corte">
                        <span class="portal-tile-label">Corte {{ $n }}</span>
                        @if ($a)
                            <span class="portal-asistencia-valor num">{{ cantidad($a['asistencia']) }}%</span>
                            <span class="portal-tile-sub">Puntualidad {{ cantidad($a['puntualidad']) }}%</span>
                            <span class="portal-tile-sub">{{ $a['inasistencias'] }} {{ $a['inasistencias'] === 1 ? 'inasistencia' : 'inasistencias' }}</span>
                        @else
                            <span class="portal-asistencia-valor portal-tile-valor-vacio">—</span>
                            <span class="portal-tile-sub">{{ $boletin->incluyeCorte($n) ? 'Sin registro' : 'Pendiente' }}</span>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="field-hint mt-3">Nota mínima para aprobar: <span class="num">{{ cantidad($boletin->notaMinima) }}</span>. La nota final es el promedio de los 4 cortes.</p>
        </section>

        {{-- Escritorio e impresión: el boletín completo --}}
        <section class="portal-escritorio boletines" aria-label="Boletín completo">
            @include('notas.boletines._boletin', ['boletin' => $boletin])
        </section>
    @endunless
</x-layouts.app>
