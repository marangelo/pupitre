@php($nombreAlumno = $alumno->nombres.' '.$alumno->apellidos)
<x-layouts.app title="Nueva matrícula" :sub="'Paso 2 de 2 · '.$nombreAlumno.' · '.$alumno->codigo" section="matriculas">
    <x-slot:actions>
        <a href="{{ route('matriculas.create', array_filter(['periodo' => $periodo?->id])) }}" class="btn btn-line pressable">← Elegir otro alumno</a>
    </x-slot:actions>

    @if (! $periodo)
        <div class="card"><div class="empty"><strong>Aún no hay años lectivos</strong>Crea el año lectivo y sus secciones para matricular.</div></div>
    @else
        <div class="card card-pad mb-4">
            <form method="GET" action="{{ route('matriculas.create') }}" class="flex flex-wrap items-end gap-3" data-mat-autoenvio>
                <input type="hidden" name="alumno" value="{{ $alumno->id }}">
                <x-campo.seleccion name="periodo" label="Año lectivo" :opciones="$periodos" :value="$periodo->id" class="min-w-40" />
                <noscript><button type="submit" class="btn btn-line">Cambiar año</button></noscript>
            </form>
        </div>

        @if ($existente)
            <div class="card card-pad">
                <div class="alerta mb-4" role="status">
                    <strong>{{ $alumno->nombres }} ya tiene matrícula en {{ $periodo->nombre }}</strong>
                    ({{ $existente->seccion->grado->nombre }} {{ $existente->seccion->nombre }}, {{ mb_strtolower($existente->estado->etiqueta()) }}).
                    Un alumno tiene una sola matrícula por año: ábrela para editarla, cambiar su sección o reactivarla.
                </div>
                <a href="{{ route('matriculas.show', $existente) }}" class="btn btn-solid pressable">Ver la matrícula</a>
            </div>
        @elseif ($secciones->isEmpty())
            <div class="card"><div class="empty"><strong>Aún no hay secciones en {{ $periodo->nombre }}</strong>Crea las secciones del año para poder matricular.</div></div>
        @else
            <div class="card card-pad">
                <form method="POST" action="{{ route('matriculas.store') }}" class="form-grid" novalidate data-mat-form>
                    @csrf
                    <input type="hidden" name="alumno_id" value="{{ $alumno->id }}">
                    @error('alumno_id')<div class="alerta" role="alert">{{ $message }}</div>@enderror

                    @include('matricula.matriculas._secciones', ['secciones' => $secciones, 'actual' => null, 'name' => 'seccion_id'])

                    <div class="form-grid-2">
                        <x-campo.texto name="fecha_matricula" label="Fecha de matrícula" type="date" :value="$matricula->fecha_matricula" required />
                        <x-campo.seleccion name="estado" label="Estado" :value="$matricula->estado" required
                                           :opciones="['activa' => 'Activa', 'pendiente' => 'Pendiente (reservada)']" />
                    </div>

                    <x-campo.seleccion name="tipo" label="Tipo de ingreso" :value="$matricula->tipo" required data-mat-tipo
                                       :opciones="collect(\App\Enums\TipoIngreso::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()])->all()"
                                       :hint="$porque ? 'Sugerido: '.$matricula->tipo->etiqueta().'. '.$porque : 'Nuevo: primera vez en el colegio. Traslado: viene de otro colegio.'" />

                    <div data-mat-procedencia>
                        <x-campo.texto name="colegio_procedencia" label="Colegio de procedencia" :value="$matricula->colegio_procedencia" maxlength="150"
                                       hint="Obligatorio en un traslado." />
                    </div>

                    <x-campo.area name="observaciones" label="Observaciones" :value="$matricula->observaciones" maxlength="2000" />

                    <x-supuesto>La matrícula nace «{{ $matricula->estado->etiqueta() }}» por defecto (<code>config/matricula.php</code>, estado_inicial). Úsala «Pendiente» si falta confirmarla.</x-supuesto>

                    <x-form-acciones guardar="Matricular" :cancelar="route('matriculas.index', ['periodo' => $periodo->id])" />
                </form>
            </div>
        @endif

        @if ($alumno->matriculas->isNotEmpty())
            <h2 class="form-seccion mt-6 mb-3 border-0 pt-0">Matrículas anteriores</h2>
            <div class="card">
                <ul class="mat-lista" role="list">
                    @foreach ($alumno->matriculas->sortByDesc(fn ($m) => $m->periodo->fecha_inicio) as $m)
                        <li>
                            <a href="{{ route('matriculas.show', $m) }}" class="mat-lista-item pressable">
                                <span><strong>{{ $m->periodo->nombre }}</strong> <span class="td-sub">{{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }} · {{ $m->tipo->etiqueta() }}</span></span>
                                @include('matricula.matriculas._estado', ['estado' => $m->estado])
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
</x-layouts.app>
