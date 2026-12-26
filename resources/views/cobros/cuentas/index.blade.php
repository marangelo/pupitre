<x-layouts.app title="Estado de cuenta" sub="Saldos por alumno o por familia. Los saldos se calculan con los recibos vigentes" section="cuentas">
    <x-slot:actions>
        <a href="{{ route('pagos.create') }}" class="btn btn-solid" data-modal-abrir="pago-buscar">Registrar pago</a>
    </x-slot:actions>

    @if (! $periodo)
        @include('cobros._sin-periodos')
    @else
        <div class="cobros-barra">
            @include('cobros._periodo', ['action' => route('cuentas.index')])
        </div>

        @include('cobros._avisos')

        @if (config('cobros.mora_activa') === false)
            <x-supuesto class="mb-4">No se cobra mora por atraso: el colegio aún no lo decide. Los cargos vencidos solo se marcan.</x-supuesto>
        @endif

        <div class="card" data-listado data-endpoint="{{ route('cuentas.buscar', ['periodo' => $periodo->id]) }}">
            <x-listado-toolbar :action="route('cuentas.index')" :listado="$listado"
                               :filtros="['todos' => 'Todos', 'con_saldo' => 'Con saldo', 'vencidos' => 'Vencidos', 'al_dia' => 'Al día']"
                               buscar="Alumno, código o encargado…" />
            <div data-results aria-live="polite" aria-busy="false">
                @include('cobros.cuentas._resultados', $listado)
            </div>
        </div>

        <div class="cobros-dos-col mt-4">
            <section class="card" aria-labelledby="t-morosidad">
                <header class="cobros-card-head">
                    <div>
                        <h2 id="t-morosidad" class="cobros-h2">Morosidad por sección</h2>
                        <p class="field-hint">Alumnos con saldo vencido en {{ $periodo->nombre }}.</p>
                    </div>
                </header>
                @if ($morosidad->isEmpty())
                    <div class="empty"><strong>Nadie tiene saldo vencido</strong>Todo al día en {{ $periodo->nombre }}.</div>
                @else
                    <div class="tbl-box">
                        <table class="tbl">
                            <thead><tr><th scope="col">Sección</th><th scope="col" class="th-num">Alumnos</th><th scope="col" class="th-num">Vencido</th></tr></thead>
                            <tbody>
                                @foreach ($morosidad as $s)
                                    <tr>
                                        <td>{{ $s->grado }} {{ $s->seccion }}</td>
                                        <td class="td-num">{{ number_format($s->alumnos_morosos) }}</td>
                                        <td class="td-num">{{ dinero($s->vencido) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if (auth()->user()->tieneRol('administrador'))
                <section class="card card-pad" aria-labelledby="t-generar">
                    <h2 id="t-generar" class="cobros-h2">Generar cargos de una sección</h2>
                    <p class="field-hint mb-3">Matrícula, papelería y mensualidades con las tarifas de {{ $periodo->nombre }}. Lo que ya existe no se duplica.</p>
                    @if (config('cobros.mensualidades_al_matricular'))
                        <x-supuesto class="mb-3">Se generan todas las mensualidades del año de una vez (recomendado), no mes a mes.</x-supuesto>
                    @else
                        <x-supuesto class="mb-3">Se generan las mensualidades solo hasta el mes en curso.</x-supuesto>
                    @endif
                    @if ($secciones)
                        <form method="POST" action="{{ route('cuentas.generar-seccion') }}" class="cobros-fila-form"
                              data-swal-confirm="¿Generar los cargos de la sección?" data-swal-texto="Se crean los que falten a cada alumno con matrícula activa o pendiente." data-swal-boton="Sí, generar">
                            @csrf
                            <x-campo.seleccion name="seccion_id" label="Sección" :opciones="$secciones" vacio="Elige la sección" required />
                            <button type="submit" class="btn btn-line">Generar</button>
                        </form>
                    @else
                        <p class="field-hint">Aún no hay secciones en {{ $periodo->nombre }}.</p>
                    @endif
                </section>
            @endif
        </div>
    @endif

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
