@php
    $nombreAlumno = $alumno->nombres.' '.$alumno->apellidos;
    $principal = $alumno->encargados->first();
    $historial = $alumno->matriculas->sortByDesc(fn ($m) => $m->periodo->fecha_inicio);
@endphp
<x-layouts.app title="Matricular" :sub="$nombreAlumno.' · '.$alumno->codigo" section="matriculas">
    <a href="{{ route('matriculas.index', array_filter(['periodo' => $periodo?->id])) }}" class="volver pressable">← Matrículas</a>

    <section class="card card-pad">
        <div class="mat-form">
            {{-- El alumno: lo que hace falta ver para matricular, sin salir de la página. --}}
            <aside class="mat-alumno" aria-label="Alumno">
                <div class="mat-alumno-cabeza">
                    @include('personas._avatar', ['nombre' => $nombreAlumno, 'foto' => $alumno->foto_ruta ? route('alumnos.foto', $alumno) : null, 'grande' => true])
                    <div class="min-w-0">
                        <strong class="mat-alumno-nombre">{{ $nombreAlumno }}</strong>
                        <span class="td-sub"><span class="num">{{ $alumno->codigo }}</span> · {{ $alumno->fecha_nacimiento->age }} años</span>
                    </div>
                </div>
                <dl class="mat-alumno-datos">
                    <div><dt>Encargado</dt><dd>
                        @if ($principal)
                            {{ $principal->nombres }} {{ $principal->apellidos }}
                            @if ($principal->telefono)<span class="td-sub block">{{ $principal->telefono }}</span>@endif
                        @else
                            <span class="td-sub">Sin encargado</span>
                        @endif
                    </dd></div>
                    <div><dt>Historial</dt><dd>
                        @forelse ($historial as $m)
                            <a href="{{ route('matriculas.show', $m) }}" class="mat-historial pressable">
                                <span><strong>{{ $m->periodo->nombre }}</strong> {{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }}</span>
                                @include('matricula.matriculas._estado', ['estado' => $m->estado])
                            </a>
                        @empty
                            <span class="td-sub">Nunca matriculado</span>
                        @endforelse
                    </dd></div>
                </dl>
                <a href="{{ route('alumnos.show', $alumno) }}" class="text-azul text-[13px] font-semibold">Ver expediente</a>
            </aside>

            <div class="mat-campos">
                @if (! $periodo)
                    <div class="empty"><strong>Aún no hay años lectivos</strong>Crea el año lectivo y sus secciones para matricular.</div>
                @else
                    @if ($existente || $secciones->isEmpty())
                        <form method="GET" action="{{ route('matriculas.create') }}" class="mat-anio" data-mat-autoenvio>
                            <input type="hidden" name="alumno" value="{{ $alumno->id }}">
                            <x-campo.seleccion name="periodo" label="Año lectivo" :opciones="$periodos" :value="$periodo->id" />
                            <noscript><button type="submit" class="btn btn-line">Cambiar año</button></noscript>
                        </form>
                    @endif

                    @if ($existente)
                        <div class="alerta" role="status">
                            <strong>{{ $alumno->nombres }} ya está matriculado en {{ $periodo->nombre }}</strong>
                            ({{ $existente->seccion->grado->nombre }} {{ $existente->seccion->nombre }}, {{ mb_strtolower($existente->estado->etiqueta()) }}).
                            Ábrela para cambiar su sección, retirarlo o reactivarlo.
                        </div>
                        <div><a href="{{ route('matriculas.show', $existente) }}" class="btn btn-solid pressable">Ver la matrícula</a></div>
                    @elseif ($secciones->isEmpty())
                        <div class="empty"><strong>Aún no hay secciones en {{ $periodo->nombre }}</strong>Crea las secciones del año para poder matricular.</div>
                    @else
                        <form method="POST" action="{{ route('matriculas.store') }}" class="mat-campos" novalidate data-mat-form>
                            @csrf
                            <input type="hidden" name="alumno_id" value="{{ $alumno->id }}">
                            @error('alumno_id')<div class="alerta" role="alert">{{ $message }}</div>@enderror

                            {{-- El año solo recarga la página (no se envía): la sección ya dice de qué año es. --}}
                            <div class="form-grid-2">
                                <x-campo.seleccion name="_periodo" label="Año lectivo" :opciones="$periodos" :value="$periodo->id" data-mat-ir-periodo />
                                <x-campo.fecha name="fecha_matricula" label="Fecha de matrícula" :value="$matricula->fecha_matricula" required />
                            </div>


                            @if ($ultima && $sugerida)
                                <p class="field-hint">En {{ $ultima->periodo->nombre }} estuvo en {{ $ultima->seccion->grado->nombre }} {{ $ultima->seccion->nombre }}: se sugiere {{ $sugerida->grado->nombre }} {{ $sugerida->nombre }}.</p>
                            @endif
                            @include('matricula.matriculas._secciones', ['secciones' => $secciones, 'actual' => null, 'name' => 'seccion_id', 'sugerida' => $sugerida?->id])

                            <details class="mas-opciones" @if ($errors->hasAny(['estado', 'observaciones'])) open @endif>
                                <summary>Más opciones</summary>
                                <div class="form-grid-2 mt-3">
                                    <x-campo.seleccion name="estado" label="Estado" :value="$matricula->estado" required
                                                       :opciones="['activa' => 'Activa', 'pendiente' => 'Pendiente (reservada)']" />
                                    <x-campo.area name="observaciones" label="Observaciones" :value="$matricula->observaciones" maxlength="2000" />
                                    <x-supuesto>La matrícula nace «{{ $matricula->estado->etiqueta() }}» por defecto (<code>config/matricula.php</code>, estado_inicial). Úsala «Pendiente» si falta confirmarla.</x-supuesto>
                                </div>
                            </details>

                            <x-form-acciones guardar="Matricular" :cancelar="route('matriculas.index', ['periodo' => $periodo->id])" />
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>