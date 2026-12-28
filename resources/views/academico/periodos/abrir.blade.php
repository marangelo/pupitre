{{--
    Abrir año: todo en una pantalla. Se copia el año de origen y solo se decide el guía de cada sección.
    El JS (initAbrirAnio en academico.js) marca las filas con guía cambiado y avisa de guías repetidos o vacíos.
--}}
@php
    $nuevo = old('nombre', $p['nombre']);
    $fecha = fn ($f) => \Illuminate\Support\Carbon::parse($f)->format('d/m/Y');
    $guiasElegidos = old('guias', collect($p['secciones'])->mapWithKeys(fn ($s) => [$s['id'] => $s['guia_id']])->all());
@endphp
<x-layouts.app :title="'Abrir año '.($nuevo ?: 'nuevo')" :sub="'Se copia '.$origen->nombre.' tal cual; solo eliges el guía de cada sección'" section="periodos">
    <a href="{{ route('periodos.index') }}" class="aca-volver pressable">← Años lectivos</a>

    @if ($anios->count() > 1)
        <nav class="abrir-origen" aria-label="Año del que se copia">
            <span class="aca-contador">Copiar de</span>
            @foreach ($anios as $id => $nombre)
                <a href="{{ route('periodos.abrir', ['desde' => $id]) }}" class="chip pressable {{ $id === $origen->id ? 'on' : '' }}"
                   @if ($id === $origen->id) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
    @endif

    <form method="POST" action="{{ route('periodos.abrir.guardar') }}" novalidate data-abrir-anio
          data-swal-confirm="¿Abrir el año {{ $nuevo }}?" data-swal-texto="Se crean las secciones, las clases, los guías y lo que marcaste. Puedes ajustar todo después." data-swal-boton="Sí, abrir">
        @csrf
        <input type="hidden" name="origen_id" value="{{ $origen->id }}">

        {{-- ---------- Nombre y calendario ---------- --}}
        <section class="card card-pad" aria-labelledby="t-anio">
            <h2 id="t-anio" class="aca-h2">El año</h2>
            <p class="aca-p">Fechas de {{ $origen->nombre }} corridas un año, en el mismo día de la semana. Los semestres y el inicio y fin del año salen de los cortes.</p>

            <div class="abrir-anio">
                <x-campo.texto name="nombre" label="Año" :value="$p['nombre']" maxlength="50" required inputmode="numeric" />
                @foreach ([1, 2, 3, 4] as $n)
                    <fieldset class="abrir-corte">
                        <legend>Corte {{ $n }} <span>· Semestre {{ $n <= 2 ? 'I' : 'II' }}</span></legend>
                        <x-campo.fecha name="cortes[{{ $n }}][fecha_inicio]" label="Desde" :value="$p['cortes'][$n]['fecha_inicio'] ?? null" required />
                        <x-campo.fecha name="cortes[{{ $n }}][fecha_fin]" label="Hasta" :value="$p['cortes'][$n]['fecha_fin'] ?? null" required />
                    </fieldset>
                @endforeach
            </div>
            @foreach (['semestres.1.fecha_inicio', 'semestres.2.fecha_inicio'] as $campo)
                @error($campo)<p class="field-error mt-2">{{ $message }}</p>@enderror
            @endforeach
        </section>

        {{-- ---------- Guías ---------- --}}
        <section class="card mt-4 abrir-guias" aria-labelledby="t-guias">
            <div class="card-pad pb-3">
                <div class="aca-card-head">
                    <div>
                        <h2 id="t-guias" class="aca-h2">Guía de cada sección</h2>
                        <p class="aca-p">Viene puesto el de {{ $origen->nombre }}. Cambia solo los que no siguen; las filas cambiadas se marcan.</p>
                    </div>
                    <p class="aca-contador" data-abrir-resumen aria-live="polite"></p>
                </div>
            </div>
            <div class="tbl-box">
                <table class="tbl abrir-tabla">
                    <thead>
                        <tr>
                            <th scope="col">Sección</th>
                            <th scope="col">Guía en {{ $origen->nombre }}</th>
                            <th scope="col">Guía en <span data-abrir-nombre>{{ $nuevo }}</span></th>
                            <th scope="col" class="text-right">Alumnos que llegan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($p['secciones'] as $s)
                            <tr data-abrir-fila data-original="{{ $s['guia_id'] }}">
                                <th scope="row" class="abrir-seccion">{{ $s['nombre'] }}</th>
                                <td class="abrir-antes" data-etq="Guía en {{ $origen->nombre }}">
                                    {{ $s['guia'] ?? '—' }}
                                    @if ($s['guia'] && ! $s['guia_id'])<span class="tag tag-neutral">Ya no está activo</span>@endif
                                </td>
                                <td>
                                    <label class="sr-only" for="guia-{{ $s['id'] }}">Guía de {{ $s['nombre'] }} en {{ $nuevo }}</label>
                                    <select id="guia-{{ $s['id'] }}" name="guias[{{ $s['id'] }}]" class="input input-select abrir-select" data-abrir-guia>
                                        <option value="">Sin guía por ahora</option>
                                        @foreach ($p['docentes'] as $id => $nombre)
                                            <option value="{{ $id }}" @selected((string) ($guiasElegidos[$s['id']] ?? '') === (string) $id)>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    <span class="abrir-aviso" data-abrir-aviso hidden></span>
                                    @error('guias.'.$s['id'])<span class="field-error">{{ $message }}</span>@enderror
                                </td>
                                <td class="num text-right abrir-llegan" data-etq="Alumnos que llegan">{{ $s['orden'] === collect($p['secciones'])->min('orden') ? 'Nuevos' : $s['llegan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ---------- Lo que se copia ---------- --}}
        <div class="abrir-copias mt-4">
            <section class="card card-pad" aria-labelledby="t-copia">
                <h2 id="t-copia" class="aca-h2">Se copia de {{ $origen->nombre }}</h2>
                <ul class="abrir-fijos">
                    <li>{{ count($p['secciones']) }} secciones con su cupo</li>
                    <li>Calendario de 2 semestres y 4 cortes</li>
                    <li>Componentes de la nota: {{ collect($p['componentes'])->map(fn ($c) => $c->nombre.' '.rtrim(rtrim((string) $c->porcentaje, '0'), '.'))->implode(' y ') }}</li>
                    <li>Nota mínima: {{ rtrim(rtrim((string) $p['nota_minima'], '0'), '.') }}</li>
                </ul>
                <div class="abrir-opciones">
                    <x-campo.casilla name="copiar_clases" :checked="true" :label="'Las clases: '.$p['clases'].' (cada docente con sus mismas materias)'"
                        :hint="$p['clasesInactivas'] ? $p['clasesInactivas'].' de docentes que ya no están activos no se copian: asígnalas después.' : 'Se cambian después en Docentes por sección, si hace falta.'" />
                    <x-campo.casilla name="copiar_precios" :checked="$p['tarifas'] > 0" :label="'Los precios de matrícula, papelería y mensualidad'"
                        :hint="$p['tarifas'] ? 'Mismos montos; se ajustan después en Cobros del año.' : $origen->nombre.' no tiene precios que copiar.'" :disabled="$p['tarifas'] === 0" />
                    <x-campo.casilla name="reinscribir" :checked="true" :label="'Pasar a los alumnos al grado siguiente: '.$p['pasan']"
                        :hint="'Todos pasan (en el colegio nadie reprueba). '.($p['egresan'] ? $p['egresan'].' del último grado egresan. ' : '').'Si alguno no regresa, se retira su matrícula y libera el cupo.'" />
                </div>
            </section>

            <section class="card card-pad" aria-labelledby="t-act">
                <h2 id="t-act" class="aca-h2">Actividades</h2>
                <p class="aca-p">Los paseos y ferias cambian cada año: marca solo los que se repiten. Los libros y otros cobros vienen marcados. Se copian con sus precios y la fecha corrida un año.</p>
                @forelse ($p['actividades'] as $a)
                    <label class="check abrir-act">
                        <input type="checkbox" name="actividades[]" value="{{ $a->id }}" @checked(in_array($a->id, old('actividades', $p['actividadesFijas'])))>
                        <span>
                            <strong class="text-ink block text-[14px]">{{ $a->nombre }}</strong>
                            <span class="field-hint">
                                {{ $a->fecha ? $fecha(\App\Servicios\Academico\AperturaAnio::correr($a->fecha)) : 'Sin fecha' }}
                                · {{ $a->costos_count ? $a->costos_count.' '.($a->costos_count === 1 ? 'precio' : 'precios') : 'sin precio' }}
                                @if ($a->obligatoria) · obligatoria @endif
                            </span>
                        </span>
                    </label>
                @empty
                    <p class="field-hint mt-3">{{ $origen->nombre }} no tiene actividades.</p>
                @endforelse
            </section>
        </div>

        <div class="abrir-pie">
            <p class="aca-p">Después podrás cambiar cualquier cosa desde su pantalla.</p>
            <button type="submit" class="btn btn-solid pressable"><span>Abrir <span data-abrir-nombre>{{ $nuevo }}</span></span></button>
        </div>
    </form>
</x-layouts.app>
