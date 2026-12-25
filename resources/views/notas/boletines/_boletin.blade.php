{{--
    Un boletín (App\Servicios\Notas\Boletin) con el formato del colegio:
    clases × C1, C2, Sem I, C3, C4, Sem II, Final, Nivel + asistencia por corte.
    Los valores de semestre y final se redondean solo para mostrarlos (el final sale de los 4 cortes sin redondear).
--}}
@php
    $ver = fn (?int $n) => $n === null ? '' : $n;
    $bajo = fn (?int $n) => $n !== null && $n < $boletin->notaMinima;
@endphp
<article class="boletin card" aria-label="Boletín de {{ $boletin->alumno }}">
    <header class="boletin-head">
        <div class="boletin-colegio">
            <x-marca tono="claro" />
            <div>
                <p class="boletin-titulo">Boletín de calificaciones</p>
                <p class="td-sub">Año lectivo {{ $boletin->periodo }}</p>
            </div>
        </div>
        <dl class="boletin-alumno">
            <div><dt>Alumno</dt><dd>{{ $boletin->alumno }}</dd></div>
            <div><dt>Código</dt><dd class="num">{{ $boletin->codigo }}</dd></div>
            <div><dt>Sección</dt><dd>{{ $boletin->seccion }}</dd></div>
            @if ($boletin->estado !== 'Activa')
                <div><dt>Matrícula</dt><dd>{{ $boletin->estado }}</dd></div>
            @endif
        </dl>
    </header>

    <div class="tbl-box">
        <table class="tbl boletin-tbl">
            <thead>
                <tr>
                    <th scope="col" class="boletin-clase">Clase</th>
                    <th scope="col" class="th-num">C1</th>
                    <th scope="col" class="th-num">C2</th>
                    <th scope="col" class="th-num boletin-sem">Sem. I</th>
                    <th scope="col" class="th-num">C3</th>
                    <th scope="col" class="th-num">C4</th>
                    <th scope="col" class="th-num boletin-sem">Sem. II</th>
                    <th scope="col" class="th-num boletin-final">Final</th>
                    <th scope="col">Nivel</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($boletin->filas as $f)
                    @php($nivel = $f->nivel())
                    <tr>
                        <th scope="row" class="boletin-clase">{{ $f->materia }}</th>
                        @foreach ([['c', 1], ['c', 2], ['s', 1], ['c', 3], ['c', 4], ['s', 2]] as [$tipo, $n])
                            @php($v = $tipo === 'c' ? $f->corteRedondeado($n) : $f->semestreRedondeado($n))
                            <td @class(['td-num', 'boletin-sem' => $tipo === 's', 'boletin-bajo' => $bajo($v)])>{{ $ver($v) }}</td>
                        @endforeach
                        @php($final = $f->finalRedondeado())
                        <td @class(['td-num boletin-final', 'boletin-bajo' => $bajo($final)])>{{ $ver($final) }}</td>
                        <td>@if ($nivel)<abbr title="{{ $nivel['nombre'] }}" class="boletin-nivel">{{ $nivel['codigo'] }}</abbr>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="boletin-pie">
        <table class="tbl boletin-asistencia">
            <caption class="boletin-caption">Asistencia</caption>
            <thead>
                <tr>
                    <th scope="col"><span class="sr-only">Dato</span></th>
                    @foreach ([1, 2, 3, 4] as $n)<th scope="col" class="th-num">C{{ $n }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach (['asistencia' => '% asistencia', 'puntualidad' => '% puntualidad', 'inasistencias' => 'Inasistencias'] as $k => $texto)
                    <tr>
                        <th scope="row">{{ $texto }}</th>
                        @foreach ([1, 2, 3, 4] as $n)
                            <td class="td-num">{{ isset($boletin->asistencias[$n]) ? cantidad($boletin->asistencias[$n][$k]) : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="boletin-notas">
            <p><strong>Nota mínima para aprobar:</strong> <span class="num">{{ cantidad($boletin->notaMinima) }}</span></p>
            <p class="td-sub">Semestre: promedio de sus 2 cortes. Final: promedio de los 4 cortes, redondeado al final.</p>
            @if ($boletin->soloCerrados)
                <p class="td-sub">Solo se muestran los cortes cerrados.</p>
            @endif
        </div>
    </div>
</article>
