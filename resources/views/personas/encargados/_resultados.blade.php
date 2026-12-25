<span data-contadores data-todos="{{ $contadores['todos'] }}" data-con_cuenta="{{ $contadores['con_cuenta'] }}" data-sin_cuenta="{{ $contadores['sin_cuenta'] }}" hidden></span>

@if (! $encargados->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay encargados que coincidan con “{{ $q }}”.
        @elseif ($contadores['todos'] === 0)
            Aún no hay encargados. Lo más cómodo es registrarlos desde el expediente del alumno.
        @else
            No hay encargados en este filtro.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl tbl-personas">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Encargado</x-th-orden>
                    <th scope="col">Teléfono</th>
                    <x-th-orden campo="alumnos" :orden="$orden" class="th-num">Alumnos</x-th-orden>
                    <th scope="col">Acceso en línea</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($encargados as $e)
                    <tr>
                        <td>
                            <a href="{{ route('encargados.show', $e) }}" class="persona-celda">
                                @include('personas._avatar', ['nombre' => $e->nombres.' '.$e->apellidos, 'foto' => null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $e->apellidos }}, {{ $e->nombres }}</strong>
                                    <span class="td-sub">{{ $e->correo ?: ($e->documento ?: 'Sin correo') }}</span>
                                </span>
                            </a>
                        </td>
                        <td class="num whitespace-nowrap">{{ $e->telefono }}</td>
                        <td class="num text-right">{{ $e->alumnos_count }}</td>
                        <td>
                            @if (! $e->usuario)
                                <span class="td-sub">Sin cuenta</span>
                            @elseif (! $e->usuario->activo)
                                <span class="tag tag-bad">Desactivada</span>
                            @elseif ($e->usuario->debe_cambiar_contrasena)
                                <span class="tag tag-warn">Clave temporal</span>
                            @else
                                <span class="tag tag-ok">Activa</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end">
                                <a href="{{ route('encargados.show', $e) }}" class="btn btn-line btn-sm pressable" aria-label="Expediente de {{ $e->nombres }} {{ $e->apellidos }}">Expediente</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$encargados" nombre="encargados" />
@endif
