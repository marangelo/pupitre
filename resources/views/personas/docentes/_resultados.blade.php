<span data-contadores data-activos="{{ $contadores['activos'] }}" data-retirados="{{ $contadores['retirados'] }}" data-todos="{{ $contadores['todos'] }}" hidden></span>

@if (! $docentes->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay docentes que coincidan con “{{ $q }}”@if ($f !== 'todos') en este filtro @endif.
        @elseif ($contadores['todos'] === 0)
            Aún no hay docentes. <a class="text-azul font-semibold" href="{{ route('docentes.create') }}">Registrar el primero</a>
        @else
            No hay docentes en este filtro.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl tbl-personas">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Docente</x-th-orden>
                    <x-th-orden campo="ingreso" :orden="$orden">Ingreso</x-th-orden>
                    <x-th-orden campo="asignaciones" :orden="$orden" class="th-num">Clases hoy</x-th-orden>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($docentes as $d)
                    <tr @class(['row-off' => ! $d->activo])>
                        <td>
                            <a href="{{ route('docentes.show', $d) }}" class="persona-celda">
                                @include('personas._avatar', ['nombre' => $d->nombres.' '.$d->apellidos, 'foto' => $d->foto_ruta ? route('docentes.foto', $d) : null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $d->apellidos }}, {{ $d->nombres }}</strong>
                                    <span class="td-sub">{{ $d->especialidad ?: $d->documento }}</span>
                                </span>
                            </a>
                        </td>
                        <td class="num whitespace-nowrap">{{ $d->fecha_ingreso?->format('d/m/Y') ?? '—' }}</td>
                        <td class="num text-right">{{ $d->asignaciones_vigentes }}</td>
                        <td>
                            @if ($d->activo)
                                <span class="tag tag-ok">Activo</span>
                                @unless ($d->usuario)<span class="td-sub">Sin cuenta</span>@endunless
                            @else
                                <span class="tag tag-bad">Retirado</span>
                                @if ($d->fecha_salida)<span class="td-sub">{{ $d->fecha_salida->format('d/m/Y') }}</span>@endif
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end">
                                <a href="{{ route('docentes.show', $d) }}" class="btn btn-line btn-sm pressable" aria-label="Ficha de {{ $d->nombres }} {{ $d->apellidos }}">Ficha</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$docentes" nombre="docentes" />
@endif
