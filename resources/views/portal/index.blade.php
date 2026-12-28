{{--
    Mis hijos: una tarjeta por hijo con acceso en línea. Con varios hijos, las pestañas cambian
    de uno a otro al instante (portal.js); sin JS, cada pestaña es un enlace ?hijo=.
--}}
@php
    $nombre = fn ($h) => trim($h->nombres.' '.$h->apellidos);
    $iniciales = fn ($h) => mb_strtoupper(mb_substr($h->nombres, 0, 1).mb_substr($h->apellidos, 0, 1));
@endphp
<x-layouts.app title="Mis hijos" sub="Notas, asistencia{{ $verCobros ? ' y cuenta' : '' }} de tus hijos en la Academia" section="portal">
    @if ($hijos->isEmpty())
        @include('portal._sin-hijos')
    @else
        @if ($hijos->count() > 1)
            <nav class="portal-hijos" role="tablist" aria-label="Elige un hijo" data-portal-hijos>
                @foreach ($hijos as $h)
                    @php $activo = $h->id === $elegido->id; @endphp
                    <a href="{{ route('portal.index', ['hijo' => $h->id]) }}" id="tab-hijo-{{ $h->id }}" role="tab"
                       class="portal-hijo-tab pressable" aria-selected="{{ $activo ? 'true' : 'false' }}" aria-controls="hijo-{{ $h->id }}"
                       tabindex="{{ $activo ? '0' : '-1' }}" data-portal-hijo="{{ $h->id }}">
                        <span class="portal-avatar" aria-hidden="true">{{ $iniciales($h) }}</span>
                        <span class="portal-hijo-nombre">{{ $h->nombres }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        @foreach ($hijos as $h)
            @php
                $r = $resumenes[$h->id];
                $m = $r['matricula'];
            @endphp
            <section id="hijo-{{ $h->id }}" class="portal-panel" data-portal-panel="{{ $h->id }}"
                     @if ($hijos->count() > 1) role="tabpanel" aria-labelledby="tab-hijo-{{ $h->id }}" @endif
                     @if ($h->id !== $elegido->id) hidden @endif>
                <header class="card portal-ficha">
                    <span class="portal-avatar portal-avatar-lg" aria-hidden="true">{{ $iniciales($h) }}</span>
                    <div class="min-w-0">
                        <h2 class="portal-ficha-nombre">{{ $nombre($h) }}</h2>
                        @if ($m)
                            <p class="portal-ficha-sub">{{ trim($m->grado.' '.$m->seccion) }} · Año {{ $m->periodo }}
                                @if ($m->estado !== 'activa')<span class="tag tag-neutral ml-1">{{ \App\Enums\EstadoMatricula::from($m->estado)->etiqueta() }}</span>@endif
                            </p>
                        @else
                            <p class="portal-ficha-sub">Aún no tiene matrícula registrada.</p>
                        @endif
                    </div>
                </header>

                @if ($m)
                    <div class="portal-mosaico">
                        {{-- Notas --}}
                        <a href="{{ route('portal.boletin', $m->id) }}" class="card portal-tile pressable">
                            <span class="portal-tile-label">
                                Notas{{ $r['corte'] ? ' · Corte '.$r['corte'] : '' }}
                            </span>
                            @if ($r['promedio'] !== null)
                                <span @class(['portal-tile-valor num', 'portal-bajo' => $r['promedio'] < $r['notaMinima']])>{{ $r['promedio'] }}</span>
                                <span class="portal-tile-sub">Promedio de {{ $r['materias'] }} {{ $r['materias'] === 1 ? 'materia' : 'materias' }} en el corte</span>
                                @if ($r['enRiesgo'])
                                    <span class="portal-tile-aviso">
                                        <span class="tag tag-warn">Por reforzar</span>
                                        {{ implode(', ', $r['enRiesgo']) }}
                                    </span>
                                @else
                                    <span class="portal-tile-aviso"><span class="tag tag-ok">Todas sobre {{ cantidad($r['notaMinima']) }}</span></span>
                                @endif
                            @else
                                <span class="portal-tile-valor portal-tile-valor-vacio">—</span>
                                <span class="portal-tile-sub">
                                    @if ($r['corte'])
                                        Aún no hay notas en el corte {{ $r['corte'] }}.
                                    @else
                                        Las notas aparecen cuando el colegio cierra cada corte.
                                    @endif
                                </span>
                            @endif
                            <span class="portal-tile-ir">Ver boletín <span aria-hidden="true">→</span></span>
                        </a>

                        {{-- Asistencia --}}
                        <div class="card portal-tile">
                            <span class="portal-tile-label">Asistencia{{ $r['corte'] ? ' · Corte '.$r['corte'] : '' }}</span>
                            @if ($r['asistencia'])
                                <span class="portal-tile-valor num">{{ cantidad($r['asistencia']['porcentaje']) }}<small>%</small></span>
                                <span class="portal-tile-sub">
                                    @if ($r['asistencia']['inasistencias'] === 0)
                                        Sin inasistencias en el corte.
                                    @else
                                        {{ $r['asistencia']['inasistencias'] }} {{ $r['asistencia']['inasistencias'] === 1 ? 'inasistencia' : 'inasistencias' }} en el corte.
                                    @endif
                                </span>
                            @else
                                <span class="portal-tile-valor portal-tile-valor-vacio">—</span>
                                <span class="portal-tile-sub">Aún no hay asistencia registrada para mostrar.</span>
                            @endif
                        </div>

                        {{-- Cuenta --}}
                        @if ($verCobros)
                            <a href="{{ route('portal.cuenta', $m->id) }}" class="card portal-tile pressable">
                                <span class="portal-tile-label">Saldo pendiente</span>
                                <span class="portal-tile-valor num">{{ dinero($r['saldo']) }}</span>
                                @if ($r['vencido'] > 0)
                                    <span class="portal-tile-aviso"><span class="tag tag-bad">{{ dinero($r['vencido']) }} vencido</span></span>
                                @elseif ($r['saldo'] > 0)
                                    <span class="portal-tile-aviso"><span class="tag tag-info">Al día, sin vencidos</span></span>
                                @else
                                    <span class="portal-tile-aviso"><span class="tag tag-ok">Todo pagado</span></span>
                                @endif
                                <span class="portal-tile-ir">Estado de cuenta <span aria-hidden="true">→</span></span>
                            </a>
                        @endif
                    </div>

                    {{-- Todos los años del hijo en el colegio --}}
                    <section class="card portal-historial" aria-labelledby="historial-{{ $h->id }}">
                        <header class="portal-historial-cab">
                            <h3 id="historial-{{ $h->id }}" class="portal-historial-titulo">Su paso por la Academia</h3>
                            <span class="portal-historial-cuenta">{{ count($historial[$h->id]) }} {{ count($historial[$h->id]) === 1 ? 'año' : 'años' }}</span>
                        </header>
                        <ol class="portal-anios-lista">
                            @foreach ($historial[$h->id] as $a)
                                @php $am = $a['matricula']; @endphp
                                <li class="portal-anio">
                                    <span class="portal-anio-num num">{{ $am->periodo }}</span>
                                    <span class="portal-anio-grado">
                                        <strong>{{ trim($am->grado.' '.$am->seccion) }}</strong>
                                        @if ($am->estado !== 'activa' && $am->estado !== 'finalizada')
                                            <span class="tag tag-neutral">{{ \App\Enums\EstadoMatricula::from($am->estado)->etiqueta() }}</span>
                                        @endif
                                    </span>

                                    <span class="portal-anio-dato">
                                        <span class="portal-anio-etq">{{ $a['final'] ? 'Promedio final' : 'Promedio a la fecha' }}</span>
                                        @if ($a['promedio'] !== null)
                                            <span @class(['portal-anio-valor num', 'portal-bajo' => $a['promedio'] < $a['notaMinima']])>{{ $a['promedio'] }}</span>
                                            @if ($a['final'])
                                                @if ($a['reprobadas'] > 0)
                                                    <span class="tag tag-warn">{{ $a['reprobadas'] }} {{ $a['reprobadas'] === 1 ? 'materia' : 'materias' }} bajo {{ cantidad($a['notaMinima']) }}</span>
                                                @else
                                                    <span class="tag tag-ok">Todas aprobadas</span>
                                                @endif
                                            @else
                                                <span class="portal-anio-sub">{{ $a['cortes'] }} de 4 cortes</span>
                                            @endif
                                        @else
                                            <span class="portal-anio-valor portal-tile-valor-vacio">—</span>
                                        @endif
                                    </span>

                                    <span class="portal-anio-dato">
                                        <span class="portal-anio-etq">Asistencia</span>
                                        @if ($a['asistencia'] !== null)
                                            <span class="portal-anio-valor num">{{ cantidad($a['asistencia']) }}<small>%</small></span>
                                            <span class="portal-anio-sub">{{ $a['inasistencias'] }} {{ $a['inasistencias'] === 1 ? 'inasistencia' : 'inasistencias' }}</span>
                                        @else
                                            <span class="portal-anio-valor portal-tile-valor-vacio">—</span>
                                        @endif
                                    </span>

                                    @if ($verCobros)
                                        <span class="portal-anio-dato">
                                            <span class="portal-anio-etq">Saldo del año</span>
                                            <span class="portal-anio-valor num">{{ dinero($a['saldo']) }}</span>
                                            @if ($a['vencido'] > 0)
                                                <span class="tag tag-bad">{{ dinero($a['vencido']) }} vencido</span>
                                            @elseif ($a['saldo'] <= 0)
                                                <span class="tag tag-ok">Pagado</span>
                                            @endif
                                        </span>
                                    @endif

                                    <span class="portal-anio-acciones">
                                        <a href="{{ route('portal.boletin', $am->id) }}" class="btn btn-line btn-sm pressable">Boletín</a>
                                        @if ($verCobros)
                                            <a href="{{ route('portal.cuenta', $am->id) }}" class="btn btn-line btn-sm pressable">Cuenta</a>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </section>
        @endforeach

        @if (config('notas.padres_ven_al_cerrar', true))
            <p class="field-hint mt-4">Las notas y la asistencia se muestran cuando el colegio cierra cada corte.</p>
        @endif
    @endif
</x-layouts.app>
