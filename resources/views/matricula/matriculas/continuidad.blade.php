<x-layouts.app title="Pasar a continuidad" :sub="$destino ? 'Matricular en '.$destino->nombre.' a los alumnos de una sección '.($origen ? 'de '.$origen->nombre : 'del año anterior') : 'Inicio de año'" section="matriculas">
    <x-slot:actions>
        <a href="{{ route('matriculas.index', array_filter(['periodo' => $destino?->id])) }}" class="btn btn-line pressable">← Matrículas</a>
    </x-slot:actions>

    @if (! $destino)
        <div class="card"><div class="empty"><strong>Aún no hay años lectivos</strong>Crea el año lectivo nuevo y sus secciones.</div></div>
    @elseif (! $origen)
        <div class="card"><div class="empty"><strong>{{ $destino->nombre }} no tiene un año anterior</strong>La continuidad pasa alumnos del año anterior al nuevo. Elige otro año:
            <form method="GET" action="{{ route('matriculas.continuidad') }}" class="mx-auto mt-4 max-w-60" data-mat-autoenvio>
                <x-campo.seleccion name="periodo" label="Año de destino" :opciones="$periodos" :value="$destino->id" />
            </form>
        </div></div>
    @else
        {{-- Paso 1: elegir de dónde a dónde (recarga la página). --}}
        <div class="card card-pad mb-4">
            <form method="GET" action="{{ route('matriculas.continuidad') }}" class="form-grid-2" data-mat-autoenvio>
                <x-campo.seleccion name="periodo" label="Año de destino" :opciones="$periodos" :value="$destino->id"
                                   :hint="'Se toman los alumnos de '.$origen->nombre.'.'" />
                <x-campo.seleccion name="origen" :label="'Sección de origen ('.$origen->nombre.')'" :value="$seccionOrigen?->id" vacio="Elige la sección"
                                   :opciones="$seccionesOrigen->mapWithKeys(fn ($s) => [$s->id => $s->grado->nombre.' '.$s->nombre.' · '.$s->ocupados.' alumnos'])->all()" />
                <noscript><button type="submit" class="btn btn-line">Ver alumnos</button></noscript>
            </form>
        </div>

        @if ($seccionesOrigen->isEmpty())
            <div class="card"><div class="empty"><strong>{{ $origen->nombre }} no tiene secciones</strong>No hay de dónde pasar alumnos.</div></div>
        @elseif ($seccionesDestino->isEmpty())
            <div class="card"><div class="empty"><strong>Aún no hay secciones en {{ $destino->nombre }}</strong>Crea las secciones del año nuevo antes de pasar a los alumnos.</div></div>
        @elseif ($seccionOrigen)
            {{-- Paso 2: marcar alumnos y elegir la sección de destino. --}}
            <form method="POST" action="{{ route('matriculas.continuidad.store') }}" class="card card-pad" novalidate data-mat-continuidad>
                @csrf
                <input type="hidden" name="seccion_origen_id" value="{{ $seccionOrigen->id }}">

                <div class="form-grid-2 mb-4">
                    <x-campo.seleccion name="seccion_destino_id" :label="'Sección de destino ('.$destino->nombre.')'" :value="$seccionDestino?->id" vacio="Elige la sección" required
                                       :opciones="$seccionesDestino->mapWithKeys(fn ($s) => [$s->id => $s->grado->nombre.' '.$s->nombre.' · '.($s->disponibles ? 'quedan '.$s->disponibles : 'llena')])->all()"
                                       hint="Sugerida: la del grado siguiente con la misma letra." />
                    <x-campo.texto name="fecha_matricula" label="Fecha de matrícula" type="date" :value="now()->toDateString()" required />
                </div>

                @if ($candidatos->isEmpty())
                    <div class="empty">
                        <strong>No hay alumnos para pasar</strong>
                        Todos los de {{ $seccionOrigen->grado->nombre }} {{ $seccionOrigen->nombre }} ya tienen matrícula en {{ $destino->nombre }}, se retiraron o están inactivos.
                    </div>
                @else
                    <fieldset>
                        <legend class="mb-2 flex w-full flex-wrap items-center justify-between gap-2">
                            <span class="field-label">Alumnos con matrícula activa o finalizada · <span class="num" data-mat-marcados>{{ $candidatos->count() }}</span> de {{ $candidatos->count() }} marcados</span>
                            <button type="button" class="btn btn-line btn-sm pressable" data-mat-todos>Marcar / desmarcar todos</button>
                        </legend>
                        @error('alumnos')<div class="field-error mb-2" role="alert">{{ $message }}</div>@enderror
                        <div class="mat-checks">
                            @php($marcados = old('alumnos'))
                            @foreach ($candidatos as $m)
                                <label class="check">
                                    <input type="checkbox" name="alumnos[]" value="{{ $m->alumno_id }}" @checked($marcados === null || in_array((string) $m->alumno_id, $marcados, true))>
                                    <span>
                                        <strong class="text-ink block text-[14px]">{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</strong>
                                        <span class="field-hint num">{{ $m->alumno->codigo }} · {{ mb_strtolower($m->estado->etiqueta()) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <x-supuesto class="mt-4">Se matriculan como «Continuidad» con el estado inicial de <code>config/matricula.php</code> ({{ config('matricula.estado_inicial') }}). Si no caben todos en la sección, no se matricula a ninguno.</x-supuesto>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-solid pressable mat-tactil">Matricular a los marcados</button>
                    </div>
                @endif
            </form>
        @endif
    @endif
</x-layouts.app>
