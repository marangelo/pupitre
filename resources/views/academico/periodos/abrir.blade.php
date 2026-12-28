{{--
    Abrir año: asistente de 6 pasos en un solo formulario (se cambia de paso sin ir al servidor).
    1 Año · 2 Guías · 3 Clases · 4 Alumnos · 5 Cobros (precios y actividades) · 6 Revisar.
    Si el servidor devuelve errores, el asistente abre en el primer paso con error.
    JS: initAbrirAnio (academico.js).
--}}
@php
    $nuevo = old('nombre', $p['nombre']);
    $corto = fn ($f) => \Illuminate\Support\Carbon::parse($f)->locale('es')->isoFormat('D MMM YYYY');
    $guiasElegidos = old('guias', collect($p['secciones'])->mapWithKeys(fn ($s) => [$s['id'] => $s['guia_id']])->all());
    $secciones = collect($p['secciones']);
    $primerGrado = $secciones->min('orden');
    $ultimo = $secciones->sortByDesc('orden')->first();
    $fijas = array_map('intval', old('actividades', $p['actividadesFijas']));
    // Si el servidor devolvió el formulario, se respeta lo marcado (aunque se hayan quitado todas).
    $materiasMarcadas = array_map('intval', old('origen_id') !== null ? old('materias', []) : collect($p['materias'])->pluck('id')->all());
    $marcado = fn (string $campo, bool $defecto) => (bool) old($campo, $defecto);
    $llave = fn (string $k) => collect($errors->keys())->contains(fn ($e) => str_starts_with($e, $k));
    $pasoInicial = match (true) {
        $llave('nombre') || $llave('cortes') || $llave('semestres') => 1,
        $llave('guias') => 2,
        $errors->any() => 6,
        default => 1,
    };
    $pasos = [1 => 'El año', 2 => 'Guías', 3 => 'Clases', 4 => 'Alumnos', 5 => 'Cobros', 6 => 'Revisar'];
@endphp
<x-layouts.app :title="'Abrir '.($nuevo ?: 'año nuevo')" :sub="'Un paso a la vez, a partir de '.$origen->nombre" section="periodos">
    <a href="{{ route('periodos.index') }}" class="aca-volver pressable">← Años lectivos</a>

    <form method="POST" action="{{ route('periodos.abrir.guardar') }}" novalidate data-abrir-anio data-paso-inicial="{{ $pasoInicial }}"
          data-materias="{{ count($p['materias']) }}" data-clases="{{ $p['clases'] }}">
        @csrf
        <input type="hidden" name="origen_id" value="{{ $origen->id }}">

        {{-- ---------- Pasos ---------- --}}
        <nav class="wiz-pasos" aria-label="Pasos para abrir el año">
            <ol>
                @foreach ($pasos as $n => $titulo)
                    <li>
                        <button type="button" class="wiz-paso pressable" data-wiz-ir="{{ $n }}">
                            <span class="wiz-paso-num" aria-hidden="true"><span>{{ $n }}</span></span>
                            <span class="wiz-paso-txt">{{ $titulo }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
            <div class="wiz-barra" aria-hidden="true"><span data-wiz-barra></span></div>
        </nav>

        {{-- 1. El año --}}
        <section class="card card-pad wiz-panel" data-wiz-panel="1" aria-labelledby="w1">
            <p class="wiz-eyebrow">Paso 1 de 6</p>
            <h2 id="w1" class="wiz-h2">¿Cómo se llama el año y cuándo es?</h2>
            <p class="aca-p">Ya vienen las fechas de {{ $origen->nombre }} corridas un año, en el mismo día de la semana. Normalmente solo hay que revisarlas.</p>
            <div class="abrir-fechas">
                <x-campo.texto name="nombre" label="Nombre del año" :value="$p['nombre']" maxlength="50" required inputmode="numeric" />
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
            @if ($anios->count() > 1)
                <p class="abrir-otro">¿Prefieres copiar de otro año?
                    @foreach ($anios as $id => $nombre)
                        @continue($id === $origen->id)
                        <a href="{{ route('periodos.abrir', ['desde' => $id]) }}" class="aca-link underline">{{ $nombre }}</a>
                    @endforeach
                </p>
            @endif
        </section>

        {{-- 2. Guías --}}
        <section class="wiz-panel" data-wiz-panel="2" aria-labelledby="w2" hidden>
            <div class="card card-pad wiz-intro">
                <p class="wiz-eyebrow">Paso 2 de 6</p>
                <div class="abrir-cab">
                    <h2 id="w2" class="wiz-h2">¿Quién es el guía de cada sección?</h2>
                    <p class="abrir-estado" data-abrir-resumen aria-live="polite"></p>
                </div>
                <p class="aca-p">Cada sección trae el guía que tuvo en {{ $origen->nombre }}. Cambia los que no siguen.</p>
            </div>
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
                        <p class="abrir-sec-nota" data-abrir-nota>@if ($s['guia'] && ! $s['guia_id']){{ $s['guia'] }} ya no está activo @endif</p>
                        @error('guias.'.$s['id'])<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. Clases --}}
        <section class="card card-pad wiz-panel" data-wiz-panel="3" aria-labelledby="w3" hidden>
            <p class="wiz-eyebrow">Paso 3 de 6</p>
            <div class="abrir-cab">
                <h2 id="w3" class="wiz-h2">¿Se repiten las clases?</h2>
                <p class="abrir-estado" data-wiz-clases-estado aria-live="polite"></p>
            </div>
            <p class="aca-p">Marca las materias que siguen igual: cada profesor conserva la suya en cada sección. Toca el nombre para ver quién la da.
                @if ($p['clasesInactivas']) Las {{ $p['clasesInactivas'] }} clases de profesores inactivos no se copian. @endif
                Lo que no marques se asigna después en Docentes por sección.</p>
            <div class="wiz-materias-barra">
                <label class="wiz-todas">
                    <input type="checkbox" class="wiz-check" data-wiz-todas>
                    <span>Todas las materias</span>
                </label>
            </div>
            <ul class="wiz-materias" data-wiz-materias>
                @foreach ($p['materias'] as $m)
                    <li @class(['wiz-materia-li', 'wiz-sin-activas' => ! $m['activas']])>
                        <input type="checkbox" class="wiz-check wiz-materia-check" name="materias[]" value="{{ $m['id'] }}"
                            data-clases="{{ $m['activas'] }}" aria-label="Copiar {{ $m['materia'] }}"
                            @checked($m['activas'] && in_array($m['id'], $materiasMarcadas)) @disabled(! $m['activas'])>
                        <details class="wiz-materia">
                            <summary>
                                <span class="wiz-materia-nombre">{{ $m['materia'] }}</span>
                                <span class="wiz-materia-secs">{{ count($m['secciones']) }} {{ count($m['secciones']) === 1 ? 'sección' : 'secciones' }}</span>
                                <span class="wiz-materia-prof">
                                    {{ collect($m['docentes'])->take(2)->implode(', ') }}@if (count($m['docentes']) > 2) y {{ count($m['docentes']) - 2 }} más @endif
                                    @if ($m['inactivas'])<span class="tag tag-warn">{{ $m['inactivas'] }} sin profesor activo</span>@endif
                                </span>
                            </summary>
                            <ul class="wiz-materia-detalle">
                                @foreach ($m['secciones'] as $x)
                                    <li @class(['wiz-inactivo' => ! $x['activo']])>
                                        <span>{{ $x['seccion'] }}</span>
                                        <span>{{ $x['docente'] }}@unless ($x['activo']) · ya no está activo, no se copia @endunless</span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </li>
                @endforeach
            </ul>
            <ul class="abrir-fijos">
                <li>{{ count($p['secciones']) }} secciones con su mismo cupo</li>
                <li>Nota: {{ collect($p['componentes'])->map(fn ($c) => $c->nombre.' '.rtrim(rtrim((string) $c->porcentaje, '0'), '.'))->implode(' + ') }} · aprueba con {{ rtrim(rtrim((string) $p['nota_minima'], '0'), '.') }}</li>
            </ul>
        </section>

        {{-- 4. Alumnos --}}
        <section class="card card-pad wiz-panel" data-wiz-panel="4" aria-labelledby="w4" hidden>
            <div class="wiz-cab-opcion">
                <div>
                    <p class="wiz-eyebrow">Paso 4 de 6</p>
                    <h2 id="w4" class="wiz-h2">Los alumnos pasan al grado siguiente</h2>
                    <p class="aca-p">En el colegio nadie reprueba: todos pasan. Si alguno no regresa, después se retira su matrícula y libera el cupo.</p>
                </div>
                <div class="wiz-opciones">
                <x-campo.casilla name="reinscribir" :checked="$marcado('reinscribir', true)" :label="'Pasar a los '.$p['pasan'].' alumnos'"
                    :hint="$ultimo && $p['egresan'] ? $p['egresan'].' de '.$ultimo['nombre'].' egresan y no se reinscriben.' : null" />
                </div>
            </div>
            @if ($p['anticipadas']['cargos'])
                <p class="wiz-aviso-ok">
                    <strong>{{ $p['anticipadas']['cargos'] }} {{ $p['anticipadas']['cargos'] === 1 ? 'alumno ya tiene' : 'alumnos ya tienen' }} su matrícula de <span data-abrir-nombre>{{ $nuevo }}</span> cobrada por adelantado</strong>
                    ({{ $p['anticipadas']['pagadas'] }} {{ $p['anticipadas']['pagadas'] === 1 ? 'pagada' : 'pagadas' }}). A ellos no se les vuelve a cobrar; lo que deban queda en su cuenta de {{ $origen->nombre }}.
                </p>
            @endif
            <ul class="wiz-llegan">
                @foreach ($secciones as $s)
                    @continue($s['orden'] === $primerGrado)
                    <li><span>{{ $s['nombre'] }}</span><strong class="num">{{ $s['llegan'] }}</strong></li>
                @endforeach
            </ul>
        </section>

        {{-- 5. Cobros: precios fijos y actividades --}}
        <section class="card card-pad wiz-panel" data-wiz-panel="5" aria-labelledby="w5" hidden>
            <p class="wiz-eyebrow">Paso 5 de 6</p>
            <h2 id="w5" class="wiz-h2">¿Qué se cobra en <span data-abrir-nombre>{{ $nuevo }}</span>?</h2>
            <p class="aca-p">Se copian los precios y las actividades que marques. Los montos se cambian después en Cobros del año.</p>

            <div class="wiz-bloque">
            <div class="wiz-cab-opcion">
                <div>
                    <h3 class="wiz-h3">Para todos los alumnos</h3>
                    <p class="aca-p">Matrícula, papelería y mensualidad, con los mismos montos en cada grado.</p>
                </div>
                <div class="wiz-opciones">
                    <x-campo.casilla name="copiar_precios" :checked="$marcado('copiar_precios', $p['tarifas'] > 0)" label="Copiar estos precios" :disabled="! $p['tarifas']"
                        :hint="$p['tarifas'] ? 'Se cambian después en Cobros del año.' : $origen->nombre.' no tiene precios que copiar.'" />
                </div>
            </div>
            @if ($p['precios']->isNotEmpty())
                <ul class="wiz-precios">
                    @foreach ($p['precios'] as $pr)
                        <li>
                            <span class="wiz-precio-nombre">{{ $pr->nombre }}</span>
                            <span class="wiz-precio-monto num">{{ dinero($pr->minimo) }}@if ((float) $pr->maximo !== (float) $pr->minimo) a {{ dinero($pr->maximo) }}@endif</span>
                            <span class="wiz-precio-nota">{{ $pr->tipo === 'mensualidad' ? 'cada mes' : 'una vez al año' }}{{ (int) $pr->grados < $p['totalGrados'] ? ' · en '.$pr->grados.' de '.$p['totalGrados'].' grados' : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            </div>

            <div class="wiz-bloque">
            <div class="wiz-cab-opcion">
                <div>
                    <h3 class="wiz-h3">Actividades y otros cobros</h3>
                    <p class="aca-p">Los libros vienen marcados. Los paseos y ferias cambian cada año: marca solo los que se repiten. Se copian con sus precios y la fecha corrida un año.</p>
                </div>
                <p class="abrir-estado wiz-acts-estado" data-wiz-acts-estado aria-live="polite"></p>
            </div>
            <div class="abrir-acts">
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
            </div>
        </section>

        {{-- 6. Revisar --}}
        <section class="wiz-panel" data-wiz-panel="6" aria-labelledby="w6" hidden>
            <div class="card card-pad wiz-intro">
                <p class="wiz-eyebrow">Paso 6 de 6</p>
                <h2 id="w6" class="wiz-h2">Revisa y abre <span data-abrir-nombre>{{ $nuevo }}</span></h2>
                <p class="aca-p">Así quedará el año. Toca «Editar» para volver a cualquier paso.</p>
            </div>
            <div class="card abrir-copia">
                <ul class="abrir-lista">
                    @foreach ([1 => 'anio', 2 => 'guias', 3 => 'clases', 4 => 'alumnos', 5 => 'cobros'] as $n => $clave)
                        <li class="abrir-item-fijo" data-revisar="{{ $clave }}">
                            <span class="abrir-check" aria-hidden="true" data-revisar-check>✓</span>
                            <span class="abrir-item-texto">
                                <strong data-revisar-titulo></strong>
                                <span data-revisar-detalle></span>
                            </span>
                            <button type="button" class="abrir-cambiar pressable" data-wiz-ir="{{ $n }}">Editar</button>
                        </li>
                    @endforeach
                </ul>
            </div>
            @if ($errors->any() && $pasoInicial === 6)
                <p class="field-error mt-3">{{ $errors->first() }}</p>
            @endif
        </section>

        {{-- ---------- Navegación ---------- --}}
        <div class="abrir-pie wiz-pie">
            <button type="button" class="btn btn-line pressable" data-wiz-atras>← Atrás</button>
            <p class="abrir-pie-resumen" data-wiz-donde aria-live="polite"></p>
            <button type="button" class="btn btn-solid pressable" data-wiz-siguiente>Siguiente →</button>
            <button type="submit" class="btn btn-solid pressable" data-wiz-abrir hidden><span>Abrir <span data-abrir-nombre>{{ $nuevo }}</span></span></button>
        </div>
    </form>
</x-layouts.app>
