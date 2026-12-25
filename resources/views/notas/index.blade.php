<x-layouts.app title="Mis clases" sub="Tus clases vigentes. Elige una clase y un corte para poner las notas" section="notas">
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
        <div class="mis-clases">
            @foreach ($secciones as $seccionId => $asignaciones)
                @php($seccion = $asignaciones->first()->seccion)
                <section class="card mis-clases-seccion" aria-labelledby="sec-{{ $seccionId }}">
                    <header class="mis-clases-head">
                        <div class="min-w-0">
                            <h2 id="sec-{{ $seccionId }}" class="mis-clases-titulo">{{ $seccion->grado->nombre }} {{ $seccion->nombre }}</h2>
                            <p class="td-sub">Año {{ $seccion->periodo->nombre }} · {{ $asignaciones->count() }} {{ $asignaciones->count() === 1 ? 'clase' : 'clases' }}</p>
                        </div>
                        @if (in_array((int) $seccionId, $guias, true))
                            <a href="{{ route('asistencias.index', ['seccion' => $seccionId]) }}" class="btn btn-line btn-sm pressable">
                                <span class="tag tag-info">Guía</span> Asistencia
                            </a>
                        @endif
                    </header>

                    <ul class="mis-clases-lista" role="list">
                        @foreach ($asignaciones as $a)
                            @php($cortesAnio = $cortes->get($seccion->periodo_id, collect()))
                            <li class="mis-clases-item">
                                <a href="{{ route('notas.planilla', $a) }}" class="mis-clases-materia pressable">{{ $a->materia->nombre }}</a>
                                <div class="mis-clases-cortes" aria-label="Cortes de {{ $a->materia->nombre }}">
                                    @forelse ($cortesAnio as $c)
                                        @php($n = $conteos["{$a->seccion_id}-{$a->materia_id}-{$c->id}"] ?? 0)
                                        <a href="{{ route('notas.planilla', [$a, 'corte' => $c->id]) }}" @class(['corte-chip pressable', 'corte-chip-cerrado' => $c->cerrado])
                                           aria-label="Corte {{ $c->numero }}: {{ $n }} {{ $n === 1 ? 'evaluación' : 'evaluaciones' }}{{ $c->cerrado ? ', cerrado' : '' }}">
                                            <span class="corte-chip-n">C{{ $c->numero }}</span>
                                            <span class="corte-chip-sub num">{{ $n }}</span>
                                            @if ($c->cerrado)
                                                <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                            @endif
                                        </a>
                                    @empty
                                        <span class="td-sub">El año aún no tiene cortes.</span>
                                    @endforelse
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <p class="td-sub mt-3">El número de cada corte es cuántas evaluaciones tiene. Con el candado, el corte está cerrado: solo lectura.</p>
    @endif
</x-layouts.app>
