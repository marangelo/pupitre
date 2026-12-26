<x-layouts.app title="Conceptos y tarifas" sub="Qué cobra el colegio y cuánto cuesta en cada grado y año" section="tarifas">
    <x-slot:actions>
        <a href="{{ route('conceptos.create') }}" class="btn btn-solid">Nuevo concepto</a>
    </x-slot:actions>

    <section class="card mb-4" aria-labelledby="t-conceptos" data-listado data-endpoint="{{ route('conceptos.buscar') }}">
        <header class="cobros-card-head">
            <div>
                <h2 id="t-conceptos" class="cobros-h2">Conceptos de cobro</h2>
                <p class="field-hint">Todo lo que el colegio puede cobrar. Si ya se usó, se desactiva en lugar de borrarse.</p>
            </div>
            <div class="cobros-cabecera-controles">
                @if ($periodo)
                    @include('cobros._periodo', ['action' => route('tarifas.index')])
                @endif
                <x-listado-toolbar class="toolbar-cabecera" :action="route('tarifas.index')" :listado="$listado" buscar="Buscar concepto…" :pagina="10" />
            </div>
        </header>
        <div data-results aria-live="polite" aria-busy="false">
            @include('cobros.tarifas._conceptos', $listado)
        </div>
    </section>

    @if (! $periodo)
        @include('cobros._sin-periodos')
    @else
        <section class="card" aria-labelledby="t-tarifas">
            <header class="cobros-card-head">
                <div>
                    <h2 id="t-tarifas" class="cobros-h2">Tarifas de {{ $periodo->nombre }}</h2>
                    <p class="field-hint">Matrícula, papelería y mensualidad por grado. Deja vacío lo que no se cobra.</p>
                </div>
            </header>

            <p class="cobros-nota" role="note">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
                <span>Cambiar una tarifa <strong>no cambia los cargos ya generados</strong>: el precio se copia al cargo cuando se genera.</span>
            </p>

            @if ($grados->isEmpty())
                <div class="empty">
                    <strong>Aún no hay grados</strong>
                    Las tarifas son por grado.
                    @if (Route::has('grados.index'))<a href="{{ route('grados.index') }}" class="text-azul font-semibold">Crear grados</a>@endif
                </div>
            @elseif ($conceptos->isEmpty())
                <div class="empty">
                    <strong>Aún no hay conceptos con tarifa</strong>
                    Crea los conceptos de tipo Matrícula, Papelería y Mensualidad.
                    <a href="{{ route('conceptos.create') }}" class="text-azul font-semibold">Nuevo concepto</a>
                </div>
            @else
                <form method="POST" action="{{ route('tarifas.guardar') }}" novalidate>
                    @csrf
                    <input type="hidden" name="periodo_id" value="{{ $periodo->id }}">
                    <div class="tbl-box">
                        <table class="tbl cobros-matriz">
                            <thead>
                                <tr>
                                    <th scope="col">Grado</th>
                                    @foreach ($conceptos as $c)
                                        <th scope="col" class="th-num">{{ $c->nombre }}<span class="td-sub">{{ $c->tipo->etiqueta() }}</span></th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($grados as $g)
                                    <tr>
                                        <th scope="row">{{ $g->nombre }}</th>
                                        @foreach ($conceptos as $c)
                                            @php
                                                $campo = "montos.{$g->id}.{$c->id}";
                                                $actual = $tarifas->get($g->id.'-'.$c->id)?->monto;
                                            @endphp
                                            <td class="td-num">
                                                <label class="sr-only" for="m-{{ $g->id }}-{{ $c->id }}">{{ $c->nombre }} de {{ $g->nombre }}</label>
                                                <input id="m-{{ $g->id }}-{{ $c->id }}" class="input cobros-monto" name="montos[{{ $g->id }}][{{ $c->id }}]"
                                                       value="{{ old($campo, $actual) }}" inputmode="decimal" autocomplete="off" placeholder="—"
                                                       @error($campo) aria-invalid="true" title="{{ $message }}" @enderror>
                                                @error($campo)<span class="field-error">{{ $message }}</span>@enderror
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-pad border-line border-t">
                        <x-form-acciones guardar="Guardar tarifas de {{ $periodo->nombre }}" />
                    </div>
                </form>
            @endif
        </section>

        @if ($periodos->count() > 1)
            <section class="card card-pad mt-4" aria-labelledby="t-copiar">
                <h2 id="t-copiar" class="cobros-h2">Copiar tarifas de otro año</h2>
                <p class="field-hint mb-3">Copia a {{ $periodo->nombre }} las tarifas que aún no tenga. Las que ya existen no se tocan.</p>
                <form method="POST" action="{{ route('tarifas.copiar') }}" class="cobros-fila-form">
                    @csrf
                    <input type="hidden" name="destino_id" value="{{ $periodo->id }}">
                    <x-campo.seleccion name="origen_id" label="Copiar desde" :opciones="$periodos->where('id', '!=', $periodo->id)->pluck('nombre', 'id')->all()" required />
                    <button type="submit" class="btn btn-line">Copiar a {{ $periodo->nombre }}</button>
                </form>
                @error('destino_id')<span class="field-error">{{ $message }}</span>@enderror
            </section>
        @endif
    @endif
</x-layouts.app>
