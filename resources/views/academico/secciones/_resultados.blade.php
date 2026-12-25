<span data-contadores @foreach ($contadores as $k => $n) data-{{ $k }}="{{ $n }}" @endforeach hidden></span>

@if (! $secciones->count())
    <div class="empty">
        @if ($q !== '' || $f !== 'todas')
            <strong>Sin resultados</strong>
            No hay secciones que coincidan con la búsqueda o el filtro.
        @else
            <strong>Aún no hay secciones en {{ $periodo->nombre }}</strong>
            @if (\App\Servicios\Academico\SeccionesDelAnio::limite() === 1)
                Cada grado tiene una sola sección. Ábrelas todas de una vez.
                <form method="POST" action="{{ route('secciones.faltantes', ['periodo' => $periodo->id]) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-solid btn-sm pressable">Abrir las secciones</button>
                </form>
            @else
                Abre una sección por cada grupo de cada grado (A, B…).
                <div class="mt-3"><a href="{{ route('secciones.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid btn-sm pressable">Crear sección</a></div>
            @endif
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl aca-tbl">
            <thead>
                <tr>
                    <x-th-orden campo="grado" :orden="$orden">Sección</x-th-orden>
                    <x-th-orden campo="cupo" :orden="$orden">Matriculados / cupo</x-th-orden>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($secciones as $s)
                    @php
                        $ocupados = (int) $s->matriculados_count;
                        $pct = $s->cupo_maximo > 0 ? min(100, round($ocupados * 100 / $s->cupo_maximo)) : 100;
                        $llena = $ocupados >= $s->cupo_maximo;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('secciones.edit', $s) }}" class="aca-link"><strong>{{ $s->grado?->nombre }} <span class="aca-seccion-letra">{{ $s->nombre }}</span></strong></a>
                        </td>
                        <td>
                            <div class="aca-cupo">
                                <span class="num aca-cupo-n">{{ $ocupados }}<span class="text-ink-soft">/{{ $s->cupo_maximo }}</span></span>
                                <span class="aca-barra" role="img" aria-label="{{ $ocupados }} de {{ $s->cupo_maximo }} lugares ocupados">
                                    <span @class(['aca-barra-relleno', 'is-llena' => $llena]) style="width: {{ $pct }}%"></span>
                                </span>
                                @if ($llena)<span class="tag tag-warn">Llena</span>@endif
                            </div>
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('secciones.edit', $s) }}" class="btn btn-line btn-sm pressable" aria-label="Editar {{ $s->grado?->nombre }} {{ $s->nombre }}">Editar</a>
                                @unless ($ocupados)
                                    <form method="POST" action="{{ route('secciones.destroy', $s) }}"
                                          data-swal-confirm="¿Eliminar {{ $s->grado?->nombre }} {{ $s->nombre }}?" data-swal-texto="La sección no tiene alumnos matriculados." data-swal-boton="Sí, eliminar" data-swal-peligro>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-line btn-sm pressable">Eliminar</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$secciones" nombre="secciones" />
@endif
