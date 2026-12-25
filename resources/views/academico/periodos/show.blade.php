@php
    $romanos = [1 => 'I', 2 => 'II'];
    $tieneEstructura = $semestres->isNotEmpty();
    $estado = $periodo->estado();
    $sugeridos = config('academico.componentes_sugeridos', []);
    $filasComponentes = old('componentes', $componentes->isNotEmpty()
        ? $componentes->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre, 'porcentaje' => rtrim(rtrim((string) $c->porcentaje, '0'), '.'), 'usado' => $c->evaluaciones_count > 0])->all()
        : $sugeridos);
@endphp
<x-layouts.app :title="'Año '.$periodo->nombre" :sub="'Del '.$periodo->fecha_inicio->format('d/m/Y').' al '.$periodo->fecha_fin->format('d/m/Y').' · '.['en_curso' => 'En curso', 'proximo' => 'Próximo', 'terminado' => 'Terminado'][$estado]" section="periodos">
    <x-slot:actions>
        <a href="{{ route('periodos.edit', $periodo) }}" class="btn btn-line pressable">Editar año</a>
        @unless ($periodo->secciones_count)
            <form method="POST" action="{{ route('periodos.destroy', $periodo) }}"
                  data-swal-confirm="¿Eliminar el año {{ $periodo->nombre }}?" data-swal-texto="Se borran también sus semestres, cortes y componentes. No tiene secciones." data-swal-boton="Sí, eliminar" data-swal-peligro>
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-line pressable">Eliminar</button>
            </form>
        @endunless
    </x-slot:actions>

    <a href="{{ route('periodos.index') }}" class="aca-volver pressable">← Años lectivos</a>

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-label">Nota mínima</div>
            <div class="kpi-value">{{ rtrim(rtrim((string) $periodo->nota_minima, '0'), '.') }}</div>
            <div class="kpi-sub">Para aprobar una clase</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Cortes</div>
            <div class="kpi-value">{{ $cortes->count() }}<span class="text-ink-soft text-[18px]">/4</span></div>
            <div class="kpi-sub">{{ $cortes->where('cerrado', true)->count() }} cerrados</div>
        </div>
        <a href="{{ route('secciones.index', ['periodo' => $periodo->id]) }}" class="kpi pressable aca-kpi-link">
            <div class="kpi-label">Secciones</div>
            <div class="kpi-value">{{ number_format($periodo->secciones_count) }}</div>
            <div class="kpi-sub">Ver secciones de {{ $periodo->nombre }} →</div>
        </a>
        <div class="kpi">
            <div class="kpi-label">Matrículas</div>
            <div class="kpi-value">{{ number_format($periodo->matriculas_count) }}</div>
            <div class="kpi-sub">Registradas este año</div>
        </div>
    </div>

    {{-- ---------- Semestres y cortes ---------- --}}
    <section class="card card-pad mt-4" aria-labelledby="t-calendario">
        <div class="aca-card-head">
            <div>
                <h2 id="t-calendario" class="aca-h2">{{ $tieneEstructura ? 'Semestres y cortes' : 'Crear estructura del año' }}</h2>
                <p class="aca-p">
                    {{ $tieneEstructura
                        ? 'Fechas de cada semestre y de sus cortes. El cierre de cada corte se hace en "Cierre de cortes".'
                        : 'Crea de una vez los 2 semestres, los 4 cortes y los componentes de nota. Revisa las fechas antes de guardar.' }}
                </p>
            </div>
        </div>

        @if (! $tieneEstructura || config('academico.sugerir_fechas'))
            <x-supuesto class="mt-3">Las fechas reales del año y de los 4 cortes aún no están confirmadas.{{ $tieneEstructura ? '' : ' Se sugieren dividiendo el año en cuatro partes iguales: corrígelas cuando el colegio las defina.' }}</x-supuesto>
        @endif

        @error('semestres')<div class="alerta aca-alerta-error mt-3" role="alert">{{ $message }}</div>@enderror

        <form method="POST" action="{{ $tieneEstructura ? route('periodos.calendario', $periodo) : route('periodos.estructura', $periodo) }}" class="mt-4 grid gap-4" novalidate data-aca-calendario>
            @csrf
            @if ($tieneEstructura) @method('PUT') @endif

            <div class="aca-semestres">
                @foreach ([1, 2] as $s)
                    @php($sem = $semestres->firstWhere('numero', $s))
                    <fieldset class="aca-semestre">
                        <legend class="aca-semestre-titulo">Semestre {{ $romanos[$s] }}</legend>
                        <div class="form-grid-2">
                            <x-campo.texto :name="'semestres['.$s.'][fecha_inicio]'" label="Inicio" type="date" required
                                :value="$sem?->fecha_inicio ?? $sugerencia['semestres'][$s]['fecha_inicio']" />
                            <x-campo.texto :name="'semestres['.$s.'][fecha_fin]'" label="Fin" type="date" required
                                :value="$sem?->fecha_fin ?? $sugerencia['semestres'][$s]['fecha_fin']" />
                        </div>

                        <div class="aca-cortes">
                            @foreach ([$s * 2 - 1, $s * 2] as $n)
                                @php($corte = $cortes->get($n))
                                <div class="aca-corte">
                                    <div class="aca-corte-head">
                                        <span class="aca-corte-num num">Corte {{ $n }}</span>
                                        @if ($corte)
                                            @if ($corte->cerrado)
                                                <span class="tag tag-neutral" title="El docente ya no puede cambiar notas">Cerrado</span>
                                            @else
                                                <span class="tag tag-ok">Abierto</span>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="form-grid-2">
                                        <x-campo.texto :name="'cortes['.$n.'][fecha_inicio]'" label="Inicio" type="date" required
                                            :value="$corte?->fecha_inicio ?? $sugerencia['cortes'][$n]['fecha_inicio']" />
                                        <x-campo.texto :name="'cortes['.$n.'][fecha_fin]'" label="Fin" type="date" required
                                            :value="$corte?->fecha_fin ?? $sugerencia['cortes'][$n]['fecha_fin']" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>

            @if (! $tieneEstructura && $componentes->isEmpty())
                <fieldset class="aca-semestre">
                    <legend class="aca-semestre-titulo">Componentes de nota</legend>
                    @include('academico.periodos._componentes', ['filas' => $filasComponentes])
                </fieldset>
            @endif

            <x-form-acciones :guardar="$tieneEstructura ? 'Guardar fechas' : 'Crear estructura del año'" />
        </form>
    </section>

    {{-- ---------- Componentes de nota ---------- --}}
    @if ($tieneEstructura || $componentes->isNotEmpty())
        <section class="card card-pad mt-4" id="componentes" aria-labelledby="t-componentes">
            <h2 id="t-componentes" class="aca-h2">Componentes de nota</h2>
            <p class="aca-p">Cuánto vale cada parte de la nota de un corte. Los porcentajes deben sumar 100.</p>

            <form method="POST" action="{{ route('periodos.componentes', $periodo) }}" class="mt-4 grid gap-4" novalidate>
                @csrf
                @method('PUT')
                @include('academico.periodos._componentes', ['filas' => $filasComponentes])
                <x-form-acciones guardar="Guardar componentes" />
            </form>
        </section>
    @endif
</x-layouts.app>
