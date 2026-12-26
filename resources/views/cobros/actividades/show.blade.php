<x-layouts.app :title="$actividad->nombre" :sub="'Actividad de '.$actividad->periodo->nombre.($actividad->fecha ? ' · '.fecha_larga($actividad->fecha) : '')" section="actividades">
    <x-slot:actions>
        <a href="{{ route('actividades.edit', $actividad) }}" class="btn btn-line">Editar</a>
        <a href="{{ route('actividades.generar', $actividad) }}" class="btn btn-solid">Generar cargos</a>
    </x-slot:actions>

    <a href="{{ route('actividades.index', ['periodo' => $actividad->periodo_id]) }}" class="cobros-volver no-print">← Volver a actividades</a>

    @include('cobros._avisos')

    <div class="kpis mb-4">
        <div class="kpi">
            <div class="kpi-label">Precios</div>
            <div class="kpi-value tabular">{{ number_format($costos->count()) }}</div>
            <div class="kpi-sub">{{ $actividad->obligatoria ? 'Actividad obligatoria' : 'Actividad opcional' }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Alumnos con cargo</div>
            <div class="kpi-value tabular">{{ number_format($resumen->alumnos) }}</div>
            <div class="kpi-sub">{{ number_format($resumen->cargos) }} cargos vigentes</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Total cargado</div>
            <div class="kpi-value tabular">{{ dinero($resumen->total) }}</div>
            <div class="kpi-sub">Monto menos descuentos</div>
        </div>
    </div>

    @if ($actividad->descripcion)
        <p class="card card-pad mb-4 text-[14px] whitespace-pre-line">{{ $actividad->descripcion }}</p>
    @endif

    <section class="card" aria-labelledby="t-precios">
        <header class="cobros-card-head">
            <div>
                <h2 id="t-precios" class="cobros-h2">Precios</h2>
                <p class="field-hint">Cuánto se cobra y a quién. Si un alumno tiene varios precios posibles, se usa el más específico (sección, luego grado, luego todos).</p>
            </div>
            <button type="button" class="btn btn-solid pressable" data-modal-abrir="precio">Agregar precio</button>
        </header>
        @if ($costos->isEmpty())
            <div class="empty"><strong>Aún no hay precios</strong>Agrega el precio para poder generar los cargos.
                <div class="mt-4"><button type="button" class="btn btn-solid pressable" data-modal-abrir="precio">Agregar precio</button></div>
            </div>
        @else
            <div class="tbl-box">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th scope="col">Concepto</th>
                            <th scope="col">Se aplica a</th>
                            <th scope="col">Sexo</th>
                            <th scope="col" class="th-num">Monto</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($costos as $c)
                            <tr>
                                <td><strong>{{ $c->concepto->nombre }}</strong></td>
                                <td>
                                    @if ($c->seccion)
                                        <span class="tag tag-info">Sección</span> {{ $c->seccion->grado->nombre }} {{ $c->seccion->nombre }}
                                    @elseif ($c->grado)
                                        <span class="tag tag-neutral">Grado</span> {{ $c->grado->nombre }}
                                    @else
                                        <span class="tag tag-neutral">General</span> Todos
                                    @endif
                                </td>
                                <td>{{ $c->sexo?->etiqueta() ?? 'Ambos' }}</td>
                                <td class="td-num">{{ dinero($c->monto) }}</td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('actividades.costos.edit', [$actividad, $c]) }}" class="btn btn-line btn-sm">Editar</a>
                                        <form method="POST" action="{{ route('actividades.costos.destroy', [$actividad, $c]) }}"
                                              data-swal-confirm="¿Quitar este precio?" data-swal-texto="Los cargos ya generados no cambian." data-swal-boton="Sí, quitar" data-swal-peligro>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-line btn-sm">Quitar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </section>

    {{-- Agregar precio, en ventana. Con error de validación se reabre. --}}
    <x-modal id="precio" titulo="Agregar precio" :sub="$actividad->nombre" :abrir="$errors->any()">
        <form method="POST" action="{{ route('actividades.costos.store', $actividad) }}" class="grid gap-4" novalidate>
            @csrf
            @include('cobros.actividades._costo-campos', ['nombreSugerido' => $actividad->nombre])
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
                <button type="submit" class="btn btn-solid pressable">Guardar precio</button>
            </div>
        </form>
    </x-modal>

    @if ($resumen->cargos == 0)
        <form method="POST" action="{{ route('actividades.destroy', $actividad) }}" class="mt-6 no-print"
              data-swal-confirm="¿Borrar «{{ $actividad->nombre }}»?" data-swal-texto="Se borran también sus precios. No tiene cargos." data-swal-boton="Sí, borrar" data-swal-peligro>
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Borrar actividad</button>
        </form>
    @endif
</x-layouts.app>
