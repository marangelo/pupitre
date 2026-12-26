<x-layouts.app :title="$alumno->nombres.' '.$alumno->apellidos" :sub="'Estado de cuenta · '.$alumno->codigo" section="cuentas">
    <x-slot:actions>
        <a href="{{ route('pagos.create', ['alumno' => $alumno->id]) }}" class="btn btn-solid">Registrar pago</a>
    </x-slot:actions>

    <a href="{{ route('cuentas.index', $matricula ? ['periodo' => $matricula->periodo_id] : []) }}" class="cobros-volver no-print">← Volver a estado de cuenta</a>

    @include('cobros._avisos')

    @if ($matriculas->isEmpty())
        <div class="card"><div class="empty"><strong>Sin matrículas</strong>El alumno no tiene matrículas: no hay cargos.</div></div>
    @else
        <div class="cobros-barra">
            @if ($matriculas->count() > 1)
                <form method="GET" action="{{ route('cuentas.alumno', $alumno) }}" class="no-print" data-cobros-autoenvio>
                    <label class="select-sm">
                        <span>Año</span>
                        <select name="matricula" class="!w-auto">
                            @foreach ($matriculas as $m)
                                <option value="{{ $m->id }}" @selected($m->id === $matricula->id)>{{ $m->periodo->nombre }} · {{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
            @endif
            <span class="field-hint">{{ $matricula->periodo->nombre }} · {{ $matricula->seccion->grado->nombre }} {{ $matricula->seccion->nombre }} · matrícula {{ mb_strtolower($matricula->estado->etiqueta()) }}</span>
            <form method="POST" action="{{ route('cuentas.generar', $matricula) }}" class="ml-auto no-print">
                @csrf
                <button type="submit" class="btn btn-line btn-sm">Generar cargos de la matrícula</button>
            </form>
        </div>

        @include('cobros.cuentas._totales')

        <section class="card mt-4" aria-labelledby="t-cargos">
            <header class="cobros-card-head">
                <h2 id="t-cargos" class="cobros-h2">Cargos</h2>
            </header>
            @if ($cargos->isEmpty())
                <div class="empty">
                    <strong>Aún no hay cargos en {{ $matricula->periodo->nombre }}</strong>
                    Usa «Generar cargos de la matrícula» para crear matrícula, papelería y mensualidades con las tarifas del año.
                </div>
            @else
                @include('cobros.cuentas._cargos')
            @endif
        </section>

        @if ($recibos->isNotEmpty())
            <section class="card mt-4" aria-labelledby="t-recibos">
                <header class="cobros-card-head"><h2 id="t-recibos" class="cobros-h2">Recibos</h2></header>
                <div class="tbl-box">
                    <table class="tbl">
                        <thead><tr><th scope="col">Recibo</th><th scope="col">Fecha</th><th scope="col">Método</th><th scope="col" class="th-num">Aplicado a este alumno</th><th scope="col">Estado</th></tr></thead>
                        <tbody>
                            @foreach ($recibos as $p)
                                <tr @class(['row-off' => $p->anulado])>
                                    <td><a href="{{ route('pagos.show', $p->id) }}" class="text-azul font-semibold">{{ $p->numero_recibo }}</a></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($p->fecha_pago)->format('d/m/Y') }}</td>
                                    <td>{{ \App\Enums\MetodoPago::from($p->metodo)->etiqueta() }}</td>
                                    <td class="td-num">{{ dinero($p->aplicado) }}</td>
                                    <td>@if ($p->anulado)<span class="tag tag-neutral">Anulado</span>@else<span class="tag tag-ok">Vigente</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endif

    @if ($alumno->encargados->isNotEmpty())
        <section class="card card-pad mt-4" aria-labelledby="t-familia">
            <h2 id="t-familia" class="cobros-h2 mb-2">Familia</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($alumno->encargados as $e)
                    <a href="{{ route('cuentas.encargado', ['encargado' => $e->id, 'periodo' => $matricula?->periodo_id]) }}" class="chip">
                        {{ $e->nombres }} {{ $e->apellidos }} · {{ $e->pivot->parentesco }}
                    </a>
                @endforeach
            </div>
            <p class="field-hint mt-2">La vista familiar muestra a todos sus hijos y el saldo de la familia.</p>
        </section>
    @endif
</x-layouts.app>
