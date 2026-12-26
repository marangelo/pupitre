<span data-contadores data-todos="{{ $contadores['todos'] }}" data-activos="{{ $contadores['activos'] }}" data-inactivos="{{ $contadores['inactivos'] }}" hidden></span>

@if (! $conceptos->count())
    <div class="empty">
        <strong>Sin conceptos</strong>
        @if ($q !== '')
            No hay conceptos que coincidan con “{{ $q }}”.
        @else
            Aún no hay conceptos en este filtro. <a href="{{ route('conceptos.create') }}" class="text-azul font-semibold">Crear concepto</a>
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Concepto</x-th-orden>
                    <x-th-orden campo="tipo" :orden="$orden">Tipo</x-th-orden>
                    <th scope="col">Uso</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($conceptos as $c)
                    @php($usado = $c->tarifas_count + $c->actividad_costos_count + $c->cargos_count > 0)
                    <tr @class(['row-off' => ! $c->activo])>
                        <td>
                            <strong>{{ $c->nombre }}</strong>
                            @unless ($c->activo)<span class="tag tag-neutral ml-1">Inactivo</span>@endunless
                        </td>
                        <td><span class="tag tag-info">{{ $c->tipo->etiqueta() }}</span></td>
                        <td>
                            <span class="td-sub whitespace-nowrap">{{ number_format($c->tarifas_count) }} tarifas · {{ number_format($c->actividad_costos_count) }} precios · {{ number_format($c->cargos_count) }} cargos</span>
                        </td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-2">
                                <a href="{{ route('conceptos.edit', $c) }}" class="btn btn-line btn-sm" aria-label="Editar {{ $c->nombre }}">Editar</a>
                                <form method="POST" action="{{ route('conceptos.estado', $c) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="activo" value="{{ $c->activo ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-line btn-sm">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button>
                                </form>
                                @unless ($usado)
                                    <form method="POST" action="{{ route('conceptos.destroy', $c) }}"
                                          data-swal-confirm="¿Borrar «{{ $c->nombre }}»?" data-swal-texto="No tiene tarifas, precios ni cargos." data-swal-boton="Sí, borrar" data-swal-peligro>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-line btn-sm">Borrar</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-paginador :p="$conceptos" nombre="conceptos" />
@endif
