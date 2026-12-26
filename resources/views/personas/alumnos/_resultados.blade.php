<span data-contadores data-activos="{{ $contadores['activos'] }}" data-inactivos="{{ $contadores['inactivos'] }}" data-todos="{{ $contadores['todos'] }}" hidden></span>

@if (! $alumnos->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay alumnos que coincidan con “{{ $q }}”@if ($f !== 'todos') en este filtro @endif.
            <a class="text-azul font-semibold" href="{{ route('alumnos.create', ['q' => $q]) }}">Registrar alumno nuevo</a>
        @elseif ($contadores['todos'] === 0)
            Aún no hay alumnos registrados. <a class="text-azul font-semibold" href="{{ route('alumnos.create') }}">Registrar el primero</a>
        @else
            No hay alumnos en este filtro.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl tbl-personas">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Alumno</x-th-orden>
                    <x-th-orden campo="codigo" :orden="$orden">Código</x-th-orden>
                    <x-th-orden campo="grado" :orden="$orden">Grado y sección{{ $periodo ? ' '.$periodo->nombre : '' }}</x-th-orden>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($alumnos as $a)
                    <tr @class(['row-off' => ! $a->activo])>
                        <td>
                            <a href="{{ route('alumnos.show', $a) }}" class="persona-celda">
                                @include('personas._avatar', ['nombre' => $a->nombres.' '.$a->apellidos, 'foto' => $a->foto_ruta ? route('alumnos.foto', $a) : null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $a->apellidos }}, {{ $a->nombres }}</strong>
                                    <span class="td-sub">{{ $a->documento ?: 'Sin documento' }}</span>
                                </span>
                            </a>
                        </td>
                        <td class="num">{{ $a->codigo }}</td>
                        <td>
                            @if ($a->grado_nombre)
                                {{ $a->grado_nombre }} {{ $a->seccion_nombre }}
                                @if ($a->matricula_estado && $a->matricula_estado !== 'activa')
                                    <span class="td-sub">Matrícula {{ \App\Enums\EstadoMatricula::from($a->matricula_estado)->etiqueta() }}</span>
                                @endif
                            @else
                                <span class="td-sub">Sin matrícula</span>
                            @endif
                        </td>
                        <td>
                            @if ($a->activo)
                                <span class="tag tag-ok">Activo</span>
                            @else
                                <span class="tag tag-bad">Inactivo</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('alumnos.show', $a) }}" class="btn btn-line btn-sm pressable" aria-label="Expediente de {{ $a->nombres }} {{ $a->apellidos }}">Expediente</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$alumnos" nombre="alumnos" />
@endif
