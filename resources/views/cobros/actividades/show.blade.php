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
                <p class="field-hint">A cada alumno se le cobra el más específico: sección, luego grado, luego general; en cada nivel, primero el de su sexo.</p>
            </div>
        </header>
        @if ($costos->isEmpty())
            <div class="empty"><strong>Aún no hay precios</strong>Agrega al menos uno para poder generar cargos.</div>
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

        <div class="card-pad border-line border-t">
            <h3 class="form-seccion !mt-0 !border-0 !pt-0">Agregar precio</h3>
            @if (! $conceptos)
                {{-- Sin conceptos de actividad: se crea aquí mismo y se vuelve a esta ficha a ponerle el precio. --}}
                <p class="field-hint mb-3">Para ponerle precio, primero dale un nombre al cobro (el que saldrá en el estado de cuenta y en el recibo).</p>
                <form method="POST" action="{{ route('conceptos.store') }}" class="grid gap-3 sm:flex sm:items-start" novalidate>
                    @csrf
                    <input type="hidden" name="tipo" value="actividad">
                    <input type="hidden" name="activo" value="1">
                    <input type="hidden" name="volver_actividad" value="{{ $actividad->id }}">
                    <div class="grow">
                        <x-campo.texto name="nombre" label="Nombre del cobro" :value="old('nombre', $actividad->nombre)" maxlength="100" required placeholder="Ej.: Libros" />
                    </div>
                    <button type="submit" class="btn btn-solid pressable sm:mt-[26px]">Crear y poner precio</button>
                </form>
            @else
                <form method="POST" action="{{ route('actividades.costos.store', $actividad) }}" class="grid gap-4" novalidate>
                    @csrf
                    @include('cobros.actividades._costo-campos')
                    <x-form-acciones guardar="Agregar precio" />
                </form>
            @endif
        </div>
    </section>

    @if ($resumen->cargos == 0)
        <form method="POST" action="{{ route('actividades.destroy', $actividad) }}" class="mt-6 no-print"
              data-swal-confirm="¿Borrar «{{ $actividad->nombre }}»?" data-swal-texto="Se borran también sus precios. No tiene cargos." data-swal-boton="Sí, borrar" data-swal-peligro>
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Borrar actividad</button>
        </form>
    @endif
</x-layouts.app>
