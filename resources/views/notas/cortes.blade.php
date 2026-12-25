<x-layouts.app title="Cierre de cortes" :sub="$periodo ? 'Año '.$periodo->nombre.'. Al cerrar un corte, los docentes ya no pueden cambiar sus notas' : 'Cierra los cortes cuando los docentes terminen de calificar'" section="cortes">
    @if ($periodos->count() > 1)
        <x-slot:actions>
            <form method="GET" action="{{ route('cortes.index') }}" class="flex items-center gap-2" data-autoenvio>
                <label class="select-sm">
                    <span class="sr-only">Año lectivo</span>
                    <select name="periodo">
                        @foreach ($periodos as $p)
                            <option value="{{ $p->id }}" @selected($p->id === $periodo?->id)>{{ $p->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript><button type="submit" class="btn btn-line btn-sm">Ver</button></noscript>
            </form>
        </x-slot:actions>
    @endif

    @if (config('notas.padres_ven_al_cerrar'))
        <x-supuesto class="mb-3">los padres ven las notas de un corte en el portal solo cuando está cerrado (opción recomendada).</x-supuesto>
    @endif

    @if (! $periodo)
        <div class="card empty">
            <strong>Aún no hay años lectivos</strong>
            Crea el año con sus semestres y cortes en «Años lectivos».
        </div>
    @elseif ($cortes->isEmpty())
        <div class="card empty">
            <strong>El año {{ $periodo->nombre }} aún no tiene cortes</strong>
            Créalos en «Años lectivos».
        </div>
    @else
        <div class="cortes-grid">
            @foreach ($cortes as $c)
                @php
                    $a = $avance[$c->id] ?? ['con_evaluaciones' => 0, 'completas' => 0, 'evaluaciones' => 0];
                    $pct = $clases > 0 ? (int) floor($a['completas'] * 100 / $clases) : 0;
                @endphp
                <article @class(['card corte-card', 'corte-card-cerrado' => $c->cerrado]) aria-labelledby="corte-{{ $c->id }}">
                    <header class="corte-card-head">
                        <h2 id="corte-{{ $c->id }}" class="corte-card-titulo">Corte {{ $c->numero }}</h2>
                        @if ($c->cerrado)
                            <span class="tag tag-neutral">Cerrado</span>
                        @else
                            <span class="tag tag-ok">Abierto</span>
                        @endif
                    </header>
                    <p class="td-sub">{{ fecha_corta($c->fecha_inicio) }} – {{ fecha_corta($c->fecha_fin) }}</p>

                    <div class="corte-avance" role="img" aria-label="{{ $a['completas'] }} de {{ $clases }} clases con todas las notas">
                        <div class="corte-avance-barra" style="width: {{ $pct }}%"></div>
                    </div>
                    <dl class="corte-datos">
                        <div><dt>Clases completas</dt><dd class="num">{{ $a['completas'] }} / {{ $clases }}</dd></div>
                        <div><dt>Con evaluaciones</dt><dd class="num">{{ $a['con_evaluaciones'] }}</dd></div>
                        <div><dt>Evaluaciones</dt><dd class="num">{{ $a['evaluaciones'] }}</dd></div>
                    </dl>

                    <form method="POST" action="{{ route('cortes.estado', $c) }}" class="mt-3"
                          @if ($c->cerrado)
                              data-swal-confirm="¿Reabrir el corte {{ $c->numero }}?" data-swal-texto="Los docentes podrán volver a cambiar sus notas{{ config('notas.padres_ven_al_cerrar') ? ' y los padres dejarán de verlas hasta que se cierre otra vez' : '' }}." data-swal-boton="Sí, reabrir"
                          @else
                              data-swal-confirm="¿Cerrar el corte {{ $c->numero }}?" data-swal-texto="Los docentes ya no podrán cambiar sus notas ni la asistencia{{ config('notas.padres_ven_al_cerrar') ? ', y los padres las verán en el portal' : '' }}.{{ $a['completas'] < $clases ? ' Aún hay '.($clases - $a['completas']).' clases sin todas las notas.' : '' }}" data-swal-boton="Sí, cerrar" data-swal-peligro
                          @endif>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="cerrado" value="{{ $c->cerrado ? 0 : 1 }}">
                        <button type="submit" class="btn {{ $c->cerrado ? 'btn-line' : 'btn-solid' }} w-full pressable">{{ $c->cerrado ? 'Reabrir corte' : 'Cerrar corte' }}</button>
                    </form>
                </article>
            @endforeach
        </div>
        <p class="td-sub mt-3">Una clase es una materia en una sección (según el plan del grado). Está completa cuando cada alumno activo tiene nota en cada evaluación del corte.</p>
    @endif
</x-layouts.app>
