{{--
    Cobros del año: todo lo que cobra el colegio y su precio, en una sola pantalla.
    Fijos (matrícula, papelería, mensualidad) → conceptos_cobro + tarifas.
    Actividades y otros (paseo, libros…) → actividades + actividad_costos.
    Una sola ventana para crear y editar (cobros.js: initCatalogo). Caja agrega los cargos al cobrar.
--}}
@php
    $meses = config('cobros.meses');
    $nombresMes = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $mesesTxt = $meses ? 'de '.$nombresMes[min($meses)].' a '.$nombresMes[max($meses)] : 'cada mes del año lectivo';
    $vence = config('cobros.dia_vencimiento_mensualidad');
    $cuando = [
        'matricula' => 'Una vez al año, a cada alumno',
        'papeleria' => 'Una vez al año, a cada alumno',
        'mensualidad' => 'Cada mes, '.$mesesTxt.($vence ? ', vence el día '.$vence : ''),
    ];
    $tipos = [
        'matricula' => ['Matrícula', 'Una vez al año', 'Se cobra una vez al año a cada alumno.'],
        'papeleria' => ['Papelería', 'Una vez al año', 'Se cobra una vez al año a cada alumno.'],
        'mensualidad' => ['Mensualidad', 'Cada mes', 'Se cobra cada mes, '.$mesesTxt.($vence ? ', y vence el día '.$vence.'.' : '.')],
        'actividad' => ['Actividad', 'Paseo, marcha, evento', 'Se cobra a quien participe: caja lo agrega al alumno al cobrarle.'],
        'otro' => ['Otro cobro', 'Libros, uniforme…', 'Se cobra a quien lo compre: caja lo agrega al alumno al cobrarle.'],
    ];

    // Estado de la ventana al volver con errores de validación.
    $clave = old('_cobro', 'nuevo');
    [$accion, $metodo] = match (true) {
        str_starts_with($clave, 'concepto-') => [route('catalogo.concepto.update', (int) substr($clave, 9)), 'PUT'],
        str_starts_with($clave, 'actividad-') => [route('catalogo.actividad.update', (int) substr($clave, 10)), 'PUT'],
        default => [route('catalogo.store'), 'POST'],
    };
    $editando = $metodo === 'PUT';
    $tipoSel = old('tipo');
    $modoSel = old('modo', 'todos');
@endphp
<x-layouts.app title="Cobros del año" sub="Todo lo que cobra el colegio y cuánto cuesta. Caja los agrega al alumno al cobrar" section="catalogo">
    <x-slot:actions>
        @if ($periodo)
            @include('cobros._periodo', ['action' => route('catalogo.index')])
            <button type="button" class="btn btn-solid pressable" data-modal-abrir="cobro-form" data-cobro-nuevo>Nuevo cobro</button>
        @endif
    </x-slot:actions>

    @if (! $periodo)
        @include('cobros._sin-periodos')
    @elseif ($grados->isEmpty())
        <div class="card"><div class="empty">
            <strong>Aún no hay grados</strong>
            Los precios son por grado.
            @if (Route::has('grados.index'))<a href="{{ route('grados.index') }}" class="text-azul font-semibold">Crear grados</a>@endif
        </div></div>
    @else
        <p class="cobros-nota mb-4" role="note">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
            <span>Aquí se define <strong>qué se cobra y cuánto</strong> en {{ $periodo->nombre }}. Cambiar un precio no cambia los cargos ya generados.</span>
        </p>

        {{-- 1. Cobros de todos los alumnos --}}
        <section class="card mb-4" aria-labelledby="t-fijos">
            <header class="cobros-card-head">
                <div>
                    <h2 id="t-fijos" class="cobros-h2">Para todos los alumnos</h2>
                    <p class="field-hint">Matrícula, papelería y mensualidad. Se le cobran a cada alumno matriculado en {{ $periodo->nombre }}.</p>
                </div>
            </header>
            @if ($fijos->isEmpty())
                <div class="empty">
                    <strong>Aún no hay matrícula, papelería ni mensualidad</strong>
                    Agrégalas con su precio.
                    <div class="mt-4"><button type="button" class="btn btn-solid pressable" data-modal-abrir="cobro-form" data-cobro-nuevo>Nuevo cobro</button></div>
                </div>
            @else
                <ul class="cobro-lista" role="list">
                    @foreach ($fijos as $f)
                        <li class="cobro-fila">
                            <div class="cobro-info">
                                <strong class="cobro-nombre">{{ $f['nombre'] }}</strong>
                                <span class="td-sub">{{ $cuando[$f['tipo']->value] }}</span>
                            </div>
                            <div class="cobro-precio">
                                @if ($f['resumen'])
                                    <strong>{{ $f['resumen'] }}</strong>
                                    @if ($f['faltan'] > 0 && $f['faltan'] < $grados->count())<span class="text-warn">Sin precio en {{ $f['faltan'] }} {{ $f['faltan'] === 1 ? 'grado' : 'grados' }}</span>@endif
                                @else
                                    <span class="tag tag-warn">Sin precio en {{ $periodo->nombre }}</span>
                                @endif
                                <span class="td-sub">{{ number_format($f['cargos']) }} {{ $f['cargos'] === 1 ? 'cargo' : 'cargos' }} en {{ $periodo->nombre }}</span>
                            </div>
                            <div class="cobro-acciones">
                                <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="cobro-form" data-cobro-editar data-cobro='@json($f['datos'])'>{{ $f['resumen'] ? 'Editar' : 'Poner precio' }}</button>
                                <form method="POST" action="{{ route('conceptos.estado', $f['concepto']) }}"
                                      data-swal-confirm="¿Desactivar «{{ $f['nombre'] }}»?" data-swal-texto="Ya no se le agregará a nadie. Lo ya cobrado no cambia." data-swal-boton="Sí, desactivar">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="activo" value="0">
                                    <button type="submit" class="icon-btn" title="Desactivar" aria-label="Desactivar {{ $f['nombre'] }}">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            {{-- Matrícula del año siguiente, cobrada por adelantado (MatriculaAnticipada) --}}
            @if ($anticipada && (! $anticipada['abierto'] || $anticipada['actividad']))
                <div class="cobro-anticipada">
                    <div class="cobro-info">
                        <strong class="cobro-nombre">Matrícula {{ $anticipada['siguiente'] }} <span class="tag tag-info">Anticipada</span></strong>
                        <span class="td-sub">Desde fin de año, a quien se queda. Al abrir {{ $anticipada['siguiente'] }} no se le cobra otra vez.</span>
                    </div>
                    <div class="cobro-precio">
                        @if ($anticipada['monto'] !== null)
                            <strong>{{ dinero($anticipada['monto']) }} para todos</strong>
                            <span class="td-sub">{{ number_format($anticipada['cargos']) }} {{ $anticipada['cargos'] === 1 ? 'cargo' : 'cargos' }} · {{ number_format($anticipada['pagadas']) }} {{ $anticipada['pagadas'] === 1 ? 'pagada' : 'pagadas' }}</span>
                        @else
                            <span class="tag tag-neutral">Sin precio: caja aún no la ofrece</span>
                        @endif
                    </div>
                    <div class="cobro-acciones">
                        @unless ($anticipada['abierto'])
                            <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="anticipada-form">{{ $anticipada['monto'] !== null ? 'Editar' : 'Poner precio' }}</button>
                        @else
                            <span class="td-sub">{{ $anticipada['siguiente'] }} ya está abierto</span>
                        @endunless
                    </div>
                </div>
            @endif
        </section>

        {{-- 2. Actividades y otros cobros --}}
        <section class="card mb-4" aria-labelledby="t-otros">
            <header class="cobros-card-head">
                <div>
                    <h2 id="t-otros" class="cobros-h2">Actividades y otros cobros</h2>
                    <p class="field-hint">Paseos, marchas, libros, uniformes… Se le cobran solo a quien corresponda: caja los agrega al alumno al cobrarle.</p>
                </div>
            </header>
            @if ($actividades->isEmpty())
                <div class="empty">
                    <strong>Aún no hay actividades ni otros cobros en {{ $periodo->nombre }}</strong>
                    Por ejemplo: Libros, Paseo al museo, Uniforme de gala.
                    <div class="mt-4"><button type="button" class="btn btn-solid pressable" data-modal-abrir="cobro-form" data-cobro-nuevo>Nuevo cobro</button></div>
                </div>
            @else
                <ul class="cobro-lista" role="list">
                    @foreach ($actividades as $a)
                        @php($act = $a['actividad'])
                        <li class="cobro-fila">
                            <div class="cobro-info">
                                <strong class="cobro-nombre">{{ $a['nombre'] }}</strong>
                                <span class="td-sub">
                                    {{ $a['tipo']->value === 'otro' ? 'Otro cobro' : 'Actividad' }}@if ($act->fecha) · {{ fecha_corta($act->fecha) }}@endif
                                    @if ($act->obligatoria) · <span class="tag tag-info">Obligatoria</span>@endif
                                </span>
                            </div>
                            <div class="cobro-precio">
                                @if ($a['resumen'])
                                    <strong>{{ $a['resumen'] }}</strong>
                                @else
                                    <span class="tag tag-warn">Sin precio</span>
                                @endif
                                <span class="td-sub">{{ number_format($a['cargos']) }} {{ $a['cargos'] === 1 ? 'cargo' : 'cargos' }}</span>
                            </div>
                            <div class="cobro-acciones">
                                <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="cobro-form" data-cobro-editar data-cobro='@json($a['datos'])'>Editar</button>
                                <a href="{{ route('actividades.show', $act) }}" class="icon-btn" title="Más opciones: precio por sección o por sexo, cobrar a varios alumnos" aria-label="Más opciones de {{ $a['nombre'] }}">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                                </a>
                                @if ($a['borrable'])
                                    <form method="POST" action="{{ route('actividades.destroy', $act) }}"
                                          data-swal-confirm="¿Borrar «{{ $a['nombre'] }}»?" data-swal-texto="Nadie lo tiene cobrado. No se puede deshacer." data-swal-boton="Sí, borrar" data-swal-peligro>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn ev-borrar" title="Borrar" aria-label="Borrar {{ $a['nombre'] }}">
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($inactivos->isNotEmpty())
            <details class="card mb-4 cobro-inactivos">
                <summary class="cobros-card-head"><span class="cobros-h2">Desactivados ({{ $inactivos->count() }})</span></summary>
                <ul class="cobro-lista" role="list">
                    @foreach ($inactivos as $c)
                        <li class="cobro-fila row-off">
                            <div class="cobro-info"><strong class="cobro-nombre">{{ $c->nombre }}</strong><span class="td-sub">{{ $c->tipo->etiqueta() }}</span></div>
                            <div class="cobro-acciones">
                                <form method="POST" action="{{ route('conceptos.estado', $c) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="activo" value="1">
                                    <button type="submit" class="btn btn-line btn-sm">Activar</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        @if ($periodos->count() > 1)
            <details class="card mb-4">
                <summary class="cobros-card-head"><span class="cobros-h2">Copiar precios de otro año</span></summary>
                <div class="card-pad">
                    <p class="field-hint mb-3">Copia a {{ $periodo->nombre }} los precios de matrícula, papelería y mensualidad que aún no tenga. Los que ya tiene no se tocan.</p>
                    <form method="POST" action="{{ route('tarifas.copiar') }}" class="cobros-fila-form">
                        @csrf
                        <input type="hidden" name="destino_id" value="{{ $periodo->id }}">
                        <x-campo.seleccion name="origen_id" label="Copiar desde" :opciones="$periodos->where('id', '!=', $periodo->id)->pluck('nombre', 'id')->all()" required />
                        <button type="submit" class="btn btn-line">Copiar a {{ $periodo->nombre }}</button>
                    </form>
                    @error('destino_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </details>
        @endif

        @if ($anticipada && ! $anticipada['abierto'])
            {{-- Precio de la matrícula anticipada --}}
            <x-modal id="anticipada-form" :titulo="'Matrícula '.$anticipada['siguiente'].' anticipada'" :sub="'Se cobra en '.$periodo->nombre" :abrir="$errors->anticipada->any()">
                <form method="POST" action="{{ route('catalogo.anticipada') }}" class="precio-form" novalidate>
                    @csrf
                    <input type="hidden" name="periodo_id" value="{{ $periodo->id }}">
                    <p class="field-hint">Ponle el precio que tendrá la matrícula en {{ $anticipada['siguiente'] }}. Caja se la ofrecerá a los alumnos de {{ $periodo->nombre }}, menos al último grado, que egresa.</p>
                    @php($errA = $errors->anticipada->first('monto_anticipada'))
                    <div class="field">
                        <label class="field-label" for="f-anticipada">Precio para todos <span class="text-danger" aria-hidden="true">*</span></label>
                        <div @class(['precio-monto', 'is-error' => $errA])>
                            <span aria-hidden="true">C$</span>
                            <input id="f-anticipada" name="monto_anticipada" value="{{ old('monto_anticipada', $anticipada['monto'] !== null ? cantidad($anticipada['monto']) : '') }}" inputmode="decimal" autocomplete="off" placeholder="0.00"
                                   @if ($errA) aria-invalid="true" aria-describedby="f-anticipada-error" @endif>
                        </div>
                        @if ($errA)<span class="field-error" id="f-anticipada-error">{{ $errA }}</span>@endif
                        @if ($anticipada['cargos'])<span class="field-hint">Los {{ $anticipada['cargos'] }} cargos ya generados conservan su precio.</span>@endif
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                        <button type="submit" class="btn btn-solid pressable">Guardar</button>
                    </div>
                </form>
            </x-modal>
        @endif

        {{-- Ventana única: nuevo cobro / editar cobro --}}
        <x-modal id="cobro-form" :titulo="$editando ? 'Editar cobro' : 'Nuevo cobro'" :sub="'Año lectivo '.$periodo->nombre" :abrir="$errors->hasAny(['tipo', 'nombre', 'fecha', 'modo', 'monto', 'montos', 'montos.*'])">
            <form method="POST" action="{{ $accion }}" class="precio-form" novalidate data-cobro-form
                  data-store="{{ route('catalogo.store') }}" data-editando="{{ $editando ? 1 : 0 }}" data-avanzado="0">
                @csrf
                <input type="hidden" name="_method" value="{{ $metodo }}">
                <input type="hidden" name="_cobro" value="{{ $clave }}">
                <input type="hidden" name="periodo_id" value="{{ $periodo->id }}">

                {{-- 1. Qué se cobra (al editar no cambia) --}}
                <fieldset class="field" data-cobro-tipos>
                    <legend class="field-label mb-1.5">¿Qué se cobra? <span class="text-danger" aria-hidden="true">*</span></legend>
                    <div class="cobro-tipos">
                        @foreach ($tipos as $v => [$t, $d, $ayuda])
                            <label class="precio-alcance">
                                <input type="radio" name="tipo" value="{{ $v }}" @checked($tipoSel === $v) data-nombre="{{ in_array($v, ['matricula', 'papeleria', 'mensualidad'], true) ? $t : '' }}" data-ayuda="{{ $ayuda }}" data-etiqueta="{{ $t }}">
                                <strong>{{ $t }}</strong>
                                <span>{{ $d }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('tipo')<span class="field-error">{{ $message }}</span>@enderror
                </fieldset>
                <p class="precio-cobro" data-cobro-tipo-txt hidden></p>
                <p class="field-hint -mt-2" data-cobro-ayuda></p>

                {{-- 2. Nombre --}}
                <x-campo.texto name="nombre" label="Nombre" maxlength="100" required placeholder="Ej.: Libros de texto" hint="Así sale en el estado de cuenta y en el recibo." />

                {{-- 3. Solo actividades y otros --}}
                <div class="form-grid-2" data-solo="actividad otro" hidden>
                    <x-campo.fecha name="fecha" label="Fecha (opcional)" hint="Si tiene fecha, vence ese día." />
                    <div data-solo="actividad" hidden>
                        <x-campo.casilla name="obligatoria" label="Obligatoria" hint="Para todos los alumnos del año." />
                    </div>
                </div>

                {{-- 4. Precio --}}
                <div class="grid gap-4" data-cobro-precio>
                    <fieldset class="field">
                        <legend class="field-label mb-1.5">Precio</legend>
                        <div class="cobro-modos">
                            <label class="precio-alcance">
                                <input type="radio" name="modo" value="todos" @checked($modoSel === 'todos')>
                                <strong>El mismo para todos</strong>
                                <span>Un solo precio para todos los grados</span>
                            </label>
                            <label class="precio-alcance">
                                <input type="radio" name="modo" value="grado" @checked($modoSel === 'grado')>
                                <strong>Según el grado</strong>
                                <span>Cada grado paga distinto</span>
                            </label>
                        </div>
                    </fieldset>

                    @php($errMonto = $errors->first('monto'))
                    <div class="field" data-modo-campo="todos">
                        <label class="field-label" for="f-monto">Monto <span class="text-danger" aria-hidden="true">*</span></label>
                        <div @class(['precio-monto', 'is-error' => $errMonto])>
                            <span aria-hidden="true">C$</span>
                            <input id="f-monto" name="monto" value="{{ old('monto') }}" inputmode="decimal" autocomplete="off" placeholder="0.00"
                                   @if ($errMonto) aria-invalid="true" aria-describedby="f-monto-error" @endif>
                        </div>
                        @if ($errMonto)<span class="field-error" id="f-monto-error">{{ $errMonto }}</span>@endif
                    </div>

                    <div class="field" data-modo-campo="grado" hidden>
                        <span class="field-label">Precio de cada grado</span>
                        <div class="cobro-grados">
                            @foreach ($grados as $g)
                                @php($e = $errors->first("montos.{$g->id}"))
                                <label class="cobro-grado" for="mg-{{ $g->id }}">
                                    <span>{{ $g->nombre }}</span>
                                    <span @class(['cobro-grado-monto', 'is-error' => $e])>
                                        <span aria-hidden="true">C$</span>
                                        <input id="mg-{{ $g->id }}" name="montos[{{ $g->id }}]" value="{{ old("montos.{$g->id}") }}" inputmode="decimal" autocomplete="off" placeholder="—" data-grado="{{ $g->id }}" @if ($e) aria-invalid="true" title="{{ $e }}" @endif>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <span class="field-hint">Deja vacío el grado al que no se le cobra.</span>
                        @error('montos')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <p class="cobros-nota" data-cobro-avanzado hidden>
                    <span>Este cobro tiene precios por sección o por sexo. Cámbialos en <a href="#" class="text-azul font-semibold" data-cobro-detalle>más opciones</a>.</span>
                </p>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                    <button type="submit" class="btn btn-solid pressable">Guardar</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
