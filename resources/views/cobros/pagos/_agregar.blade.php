{{--
    "¿Falta cobrar algo?": cobros definidos en Cobros del año que el alumno (o sus hermanos) aún no tiene.
    Agregar crea el cargo con su precio (GeneradorCargos) y vuelve aquí para cobrarlo.
    $porAgregar: CobrosPorAgregar::para(); $alumno / $encargado: la persona elegida.
--}}
@if ($porAgregar)
    <section class="card mb-4 agregar-cobro" aria-labelledby="t-agregar">
        <header class="cobros-card-head">
            <div>
                <h2 id="t-agregar" class="cobros-h2">¿Falta cobrar algo?</h2>
                <p class="field-hint">Cobros del año que aún no tiene. Agrégalo y aparece abajo para cobrarlo.</p>
            </div>
        </header>
        @foreach ($porAgregar as $p)
            <div class="agregar-alumno">
                @if (count($porAgregar) > 1 || $encargado)
                    <p class="agregar-quien"><strong>{{ $p['alumno'] }}</strong> <span class="td-sub">{{ $p['seccion'] }} · {{ $p['periodo'] }}</span></p>
                @endif
                <ul class="cobro-lista" role="list">
                    @if ($p['fijos'])
                        <li class="agregar-fila">
                            <div class="min-w-0">
                                <strong class="text-ink block">Cobros del año {{ $p['periodo'] }}</strong>
                                <span class="td-sub">
                                    @foreach ($p['fijos']['lineas'] as $l)
                                        {{ $l['nombre'] }}{{ $l['cantidad'] > 1 ? ' ('.$l['cantidad'].' meses × '.dinero($l['monto']).')' : ' '.dinero($l['monto']) }}@if (! $loop->last) · @endif
                                    @endforeach
                                </span>
                            </div>
                            <span class="agregar-monto tabular">{{ dinero($p['fijos']['total']) }}</span>
                            <form method="POST" action="{{ route('pagos.agregar') }}">
                                @csrf
                                <input type="hidden" name="matricula_id" value="{{ $p['matricula_id'] }}">
                                <input type="hidden" name="que" value="fijos">
                                <input type="hidden" name="alumno" value="{{ $alumno?->id }}">
                                <input type="hidden" name="encargado" value="{{ $encargado?->id }}">
                                <button type="submit" class="btn btn-line btn-sm pressable">Agregar</button>
                            </form>
                        </li>
                    @endif
                    @foreach ($p['actividades'] as $a)
                        <li class="agregar-fila">
                            <div class="min-w-0"><strong class="text-ink block">{{ $a['nombre'] }}</strong></div>
                            <span class="agregar-monto tabular">{{ dinero($a['total']) }}</span>
                            <form method="POST" action="{{ route('pagos.agregar') }}">
                                @csrf
                                <input type="hidden" name="matricula_id" value="{{ $p['matricula_id'] }}">
                                <input type="hidden" name="que" value="actividad">
                                <input type="hidden" name="actividad_id" value="{{ $a['id'] }}">
                                <input type="hidden" name="alumno" value="{{ $alumno?->id }}">
                                <input type="hidden" name="encargado" value="{{ $encargado?->id }}">
                                <button type="submit" class="btn btn-line btn-sm pressable">Agregar</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
@endif
