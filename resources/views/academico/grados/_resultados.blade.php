<span data-contadores @foreach ($contadores as $k => $n) data-{{ $k }}="{{ $n }}" @endforeach hidden></span>

@if (! $grados->count())
    <div class="empty">
        @if ($q !== '' || $f !== 'todos')
            <strong>Sin resultados</strong>
            No hay grados que coincidan con la búsqueda o el filtro.
        @else
            <strong>Aún no hay grados</strong>
            Crea los grados del colegio en su orden (el orden sirve para promover al grado siguiente).
            <div class="mt-3"><a href="{{ route('grados.create') }}" class="btn btn-solid btn-sm pressable">Crear grado</a></div>
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl aca-tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Grado</x-th-orden>
                    <x-th-orden campo="orden" :orden="$orden" class="th-num">Orden</x-th-orden>
                    <th scope="col" class="th-num">Materias</th>
                    <th scope="col" class="th-num">Secciones</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grados as $g)
                    <tr>
                        <td><a href="{{ route('grados.edit', $g) }}" class="aca-link"><strong>{{ $g->nombre }}</strong></a></td>
                        <td class="td-num num">{{ $g->orden }}</td>
                        <td class="td-num">
                            @if ($g->materias_count)
                                <span class="num">{{ $g->materias_count }}</span>
                            @else
                                <span class="tag tag-warn">Sin plan</span>
                            @endif
                        </td>
                        <td class="td-num num">{{ number_format($g->secciones_count) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('grados.edit', $g) }}#plan" class="btn btn-line btn-sm pressable" aria-label="Plan de estudio de {{ $g->nombre }}">Plan</a>
                                <a href="{{ route('grados.edit', $g) }}" class="btn btn-line btn-sm pressable" aria-label="Editar {{ $g->nombre }}">Editar</a>
                                @unless ($g->secciones_count)
                                    <form method="POST" action="{{ route('grados.destroy', $g) }}"
                                          data-swal-confirm="¿Eliminar {{ $g->nombre }}?" data-swal-texto="Se quita también su plan de estudio." data-swal-boton="Sí, eliminar" data-swal-peligro>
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

    <x-paginador :p="$grados" nombre="grados" />
@endif
