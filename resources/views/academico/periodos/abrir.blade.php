{{--
    Abrir año. Lo único que se decide es el guía de cada sección (arriba, en tarjetas); todo lo demás
    se copia igual y se muestra como una lista corta, con "Cambiar" para quien lo necesite.
    Al pie, siempre visible, lo que se va a crear. JS: initAbrirAnio (academico.js).
--}}
@php
    $nuevo = old('nombre', $p['nombre']);
    $corto = fn ($f) => \Illuminate\Support\Carbon::parse($f)->locale('es')->isoFormat('D MMM YYYY');
    $guiasElegidos = old('guias', collect($p['secciones'])->mapWithKeys(fn ($s) => [$s['id'] => $s['guia_id']])->all());
    $primerGrado = collect($p['secciones'])->min('orden');
    $fijas = old('actividades', $p['actividadesFijas']);
    $errFechas = collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'cortes') || str_starts_with($k, 'semestres') || $k === 'nombre');
    $c1 = $p['cortes'][1]['fecha_inicio'] ?? null;
    $c4 = $p['cortes'][4]['fecha_fin'] ?? null;
@endphp
<x-layouts.app :title="'Abrir '.($nuevo ?: 'año nuevo')" :sub="'Copia de '.$origen->nombre.'. Solo falta elegir los guías.'" section="periodos">
    <a href="{{ route('periodos.index') }}" class="aca-volver pressable">← Años lectivos</a>

    <form method="POST" action="{{ route('periodos.abrir.guardar') }}" novalidate data-abrir-anio
          data-swal-confirm="¿Abrir {{ $nuevo }}?" data-swal-texto="Se crea el año con todo lo de la lista. Después puedes ajustar cualquier cosa." data-swal-boton="Sí, abrir">
        @csrf
        <input type="hidden" name="origen_id" value="{{ $origen->id }}">

        {{-- ---------- 1. Lo que hay que decidir: los guías ---------- --}}
        <section aria-labelledby="t-guias">
            <div class="abrir-cab">
                <h2 id="t-guias" class="abrir-h2">Guías de {{ $nuevo }}</h2>
                <p class="abrir-estado" data-abrir-resumen aria-live="polite"></p>
            </div>
            <p class="aca-p">Cada sección trae el guía que tuvo en {{ $origen->nombre }}. Cambia los que no siguen.</p>

            <div class="abrir-secciones">
                @foreach ($p['secciones'] as $s)
                    <div class="abrir-sec" data-abrir-fila data-original="{{ $s['guia_id'] }}" data-antes="{{ $s['guia'] }}">
                        <div class="abrir-sec-cab">
                            <label class="abrir-sec-nombre" for="guia-{{ $s['id'] }}">{{ $s['nombre'] }}</label>
                            <span class="abrir-sec-alumnos">{{ $s['orden'] === $primerGrado ? 'Alumnos nuevos' : $s['llegan'].' alumnos' }}</span>
                        </div>
                        <select id="guia-{{ $s['id'] }}" name="guias[{{ $s['id'] }}]" class="input input-select" data-abrir-guia>
                            <option value="">Sin guía por ahora</option>
                            @foreach ($p['docentes'] as $id => $nombre)
                                <option value="{{ $id }}" @selected((string) ($guiasElegidos[$s['id']] ?? '') === (string) $id)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                        <p class="abrir-sec-nota" data-abrir-nota>
                            @if ($s['guia'] && ! $s['guia_id'])
                                {{ $s['guia'] }} ya no está activo
                            @endif
                        </p>
                        @error('guias.'.$s['id'])<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ---------- 2. Lo demás se copia igual ---------- --}}
        <section class="card abrir-copia" aria-labelledby="t-copia">
            <h2 id="t-copia" class="abrir-h2 abrir-copia-titulo">Lo demás se copia igual que {{ $origen->nombre }}</h2>

            <ul class="abrir-lista">
                {{-- Año y fechas --}}
                <li>
                    <details class="abrir-item" @if ($errFechas) open @endif>
                        <summary>
                            <span class="abrir-check" aria-hidden="true">✓</span>
                            <span class="abrir-item-texto">
                                <strong>Año {{ $nuevo }}</strong>
                                <span>{{ $c1 ? $corto($c1) : '' }} al {{ $c4 ? $corto($c4) : '' }} · 2 semestres y 4 cortes, mismos días de la semana</span>
                            </span>
                            <span class="abrir-cambiar">Cambiar</span>
                        </summary>
                        <div class="abrir-item-cuerpo">
                            <div class="abrir-fechas">
                                <x-campo.texto name="nombre" label="Nombre del año" :value="$p['nombre']" maxlength="50" required inputmode="numeric" />
                                @foreach ([1, 2, 3, 4] as $n)
                                    <fieldset class="abrir-corte">
                                        <legend>Corte {{ $n }}</legend>
                                        <x-campo.fecha name="cortes[{{ $n }}][fecha_inicio]" label="Desde" :value="$p['cortes'][$n]['fecha_inicio'] ?? null" required />
                                        <x-campo.fecha name="cortes[{{ $n }}][fecha_fin]" label="Hasta" :value="$p['cortes'][$n]['fecha_fin'] ?? null" required />
                                    </fieldset>
                                @endforeach
                            </div>
                            @foreach (['semestres.1.fecha_inicio', 'semestres.2.fecha_inicio'] as $campo)
                                @error($campo)<p class="field-error mt-2">{{ $message }}</p>@enderror
                            @endforeach
                            @if ($anios->count() > 1)
                                <p class="abrir-otro">Copiar de otro año:
                                    @foreach ($anios as $id => $nombre)
                                        @continue($id === $origen->id)
                                        <a href="{{ route('periodos.abrir', ['desde' => $id]) }}" class="aca-link underline">{{ $nombre }}</a>
                                    @endforeach
                                </p>
                            @endif
                        </div>
                    </details>
                </li>

                {{-- Secciones, nota y componentes: no se eligen --}}
                <li class="abrir-item abrir-item-fijo">
                    <span class="abrir-check" aria-hidden="true">✓</span>
                    <span class="abrir-item-texto">
                        <strong>{{ count($p['secciones']) }} secciones</strong>
                        <span>Mismo cupo · nota {{ collect($p['componentes'])->map(fn ($c) => $c->nombre.' '.rtrim(rtrim((string) $c->porcentaje, '0'), '.'))->implode(' + ') }} · aprueba con {{ rtrim(rtrim((string) $p['nota_minima'], '0'), '.') }}</span>
                    </span>
                </li>

                @php
                    $opciones = [
                        ['copiar_clases', true, $p['clases'].' clases', 'Cada profesor con sus mismas materias'.($p['clasesInactivas'] ? '. '.$p['clasesInactivas'].' de profesores inactivos quedan para asignar' : '')],
                        ['copiar_precios', $p['tarifas'] > 0, 'Precios', $p['tarifas'] ? 'Matrícula, papelería y mensualidad con los mismos montos' : $origen->nombre.' no tiene precios'],
                        ['reinscribir', true, $p['pasan'].' alumnos pasan de grado', 'Todos pasan'.($p['egresan'] ? ' · '.$p['egresan'].' de '.collect($p['secciones'])->sortByDesc('orden')->first()['nombre'].' egresan' : '')],
                    ];
                @endphp
                @foreach ($opciones as [$campo, $marcado, $titulo, $detalle])
                    <li>
                        <details class="abrir-item" data-abrir-opcion>
                            <summary>
                                <span class="abrir-check" aria-hidden="true" data-abrir-check>✓</span>
                                <span class="abrir-item-texto">
                                    <strong data-abrir-titulo>{{ $titulo }}</strong>
                                    <span>{{ $detalle }}</span>
                                </span>
                                <span class="abrir-cambiar">Cambiar</span>
                            </summary>
                            <div class="abrir-item-cuerpo">
                                <x-campo.casilla :name="$campo" :checked="$marcado" :label="match ($campo) { 'copiar_clases' => 'Copiar las clases', 'copiar_precios' => 'Copiar los precios', default => 'Pasar a los alumnos al grado siguiente' }" :disabled="$campo === 'copiar_precios' && ! $p['tarifas']"
                                    :hint="match ($campo) { 'copiar_clases' => 'Si lo quitas, las clases se asignan después en Docentes por sección.', 'copiar_precios' => 'Si lo quitas, los precios se ponen después en Cobros del año.', default => 'Si alguno no regresa, después se retira su matrícula y libera el cupo.' }" />
                            </div>
                        </details>
                    </li>
                @endforeach

                {{-- Actividades --}}
                <li>
                    <details class="abrir-item" data-abrir-actividades>
                        <summary>
                            <span class="abrir-check" aria-hidden="true">✓</span>
                            <span class="abrir-item-texto">
                                <strong data-abrir-act-titulo></strong>
                                <span>Los paseos y ferias cambian cada año: elige cuáles se repiten</span>
                            </span>
                            <span class="abrir-cambiar">Cambiar</span>
                        </summary>
                        <div class="abrir-item-cuerpo abrir-acts">
                            @forelse ($p['actividades'] as $a)
                                <label class="check">
                                    <input type="checkbox" name="actividades[]" value="{{ $a->id }}" data-nombre="{{ $a->nombre }}" @checked(in_array($a->id, $fijas))>
                                    <span>
                                        <strong class="text-ink block text-[14px]">{{ $a->nombre }}</strong>
                                        <span class="field-hint">{{ $a->fecha ? $corto(\App\Servicios\Academico\AperturaAnio::correr($a->fecha)) : 'Sin fecha' }}{{ $a->costos_count ? '' : ' · sin precio' }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="field-hint">{{ $origen->nombre }} no tiene actividades.</p>
                            @endforelse
                        </div>
                    </details>
                </li>
            </ul>
        </section>

        {{-- ---------- Pie: qué va a pasar ---------- --}}
        <div class="abrir-pie">
            <p class="abrir-pie-resumen" data-abrir-pie aria-live="polite"></p>
            <button type="submit" class="btn btn-solid pressable"><span>Abrir <span data-abrir-nombre>{{ $nuevo }}</span></span></button>
        </div>
    </form>
</x-layouts.app>
