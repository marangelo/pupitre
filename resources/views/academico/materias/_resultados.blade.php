<span data-contadores @foreach ($contadores as $k => $n) data-{{ $k }}="{{ $n }}" @endforeach hidden></span>

@if (! $materias->count())
    <div class="empty">
        @if ($q !== '' || $f !== 'todas')
            <strong>Sin resultados</strong>
            No hay materias que coincidan con la búsqueda o el filtro.
        @else
            <strong>Aún no hay materias</strong>
            Crea las clases que aparecen en el boletín, con su escala y su posición.
            <div class="mt-3"><a href="{{ route('materias.create') }}" class="btn btn-solid btn-sm pressable">Crear materia</a></div>
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl aca-tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Materia</x-th-orden>
                    <x-th-orden campo="orden" :orden="$orden" class="th-num">Boletín</x-th-orden>
                    <th scope="col">Escala</th>
                    <th scope="col" class="th-num">Grados</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($materias as $m)
                    <tr>
                        <td>
                            <a href="{{ route('materias.edit', $m) }}" class="aca-link"><strong>{{ $m->nombre }}</strong></a>
                            <span class="td-sub">{{ $m->codigo }}</span>
                        </td>
                        <td class="td-num num">{{ $m->orden_boletin }}</td>
                        <td><span class="tag tag-neutral">{{ $m->escala?->nombre }}</span></td>
                        <td class="td-num">
                            @if ($m->grados_count)
                                <span class="num">{{ $m->grados_count }}</span>
                            @else
                                <span class="tag tag-warn">Sin plan</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('materias.edit', $m) }}" class="btn btn-line btn-sm pressable" aria-label="Editar {{ $m->nombre }}">Editar</a>
                                @unless ($m->grados_count)
                                    <form method="POST" action="{{ route('materias.destroy', $m) }}"
                                          data-swal-confirm="¿Eliminar {{ $m->nombre }}?" data-swal-texto="No está en ningún plan de estudio." data-swal-boton="Sí, eliminar" data-swal-peligro>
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

    <x-paginador :p="$materias" nombre="materias" />
@endif
