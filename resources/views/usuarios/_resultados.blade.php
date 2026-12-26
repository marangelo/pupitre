@if ($contadores)
    <span data-contadores data-todos="{{ $contadores['todos'] }}" data-activos="{{ $contadores['activos'] }}" data-inactivos="{{ $contadores['inactivos'] }}" hidden></span>
@endif

@if ($error)
    <div class="empty">
        <strong>Sin conexión a la base de datos</strong>
        No se pudo consultar MySQL. Revisa que el contenedor esté arriba y los datos DB_* del .env.
    </div>
@elseif (! $usuarios->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay usuarios que coincidan con “{{ $q }}”@if ($f !== 'todos') en este filtro @endif.
        @else
            No hay usuarios en este filtro.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Usuario</x-th-orden>
                    <th scope="col">Roles</th>
                    <th scope="col">Estado</th>
                    <x-th-orden campo="acceso" :orden="$orden">Último acceso</x-th-orden>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $u)
                    @php($soyYo = $yo?->is($u))
                    <tr @class(['row-off' => ! $u->activo])>
                        <td>
                            <strong>{{ $u->nombre }}</strong>
                            @if ($soyYo)<span class="tag tag-info ml-1">Tú</span>@endif
                            <span class="td-sub">{{ $u->correo }}</span>
                        </td>
                        <td>
                            <span class="flex flex-wrap gap-1">
                                @forelse ($u->listaRoles() as $rol)
                                    <span class="tag tag-neutral">{{ $rol->etiqueta() }}</span>
                                @empty
                                    <span class="td-sub">Sin rol</span>
                                @endforelse
                            </span>
                        </td>
                        <td>
                            @if (! $u->activo)
                                <span class="tag tag-bad">Inactivo</span>
                            @elseif ($u->debe_cambiar_contrasena)
                                <span class="tag tag-warn" title="Entró o entrará con una clave temporal">Clave temporal</span>
                            @else
                                <span class="tag tag-ok">Activo</span>
                            @endif
                        </td>
                        <td>
                            @if ($u->ultimo_acceso)
                                {{ fecha_corta($u->ultimo_acceso) }}
                                <span class="td-sub">{{ $u->ultimo_acceso->format('H:i') }}</span>
                            @else
                                <span class="td-sub">Nunca</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-2">
                                <a href="{{ route('usuarios.edit', $u) }}" class="btn btn-line btn-sm" aria-label="Editar a {{ $u->nombre }}">Editar</a>
                                @unless ($soyYo)
                                    <form method="POST" action="{{ route('usuarios.restablecer', $u) }}"
                                          data-swal-confirm="¿Restablecer la contraseña de {{ $u->nombre }}?" data-swal-texto="Se generará una clave temporal para entregarle. Deberá cambiarla al entrar." data-swal-boton="Sí, restablecer">
                                        @csrf
                                        <button type="submit" class="btn btn-line btn-sm" @disabled(! $u->activo)>Restablecer clave</button>
                                    </form>
                                    <form method="POST" action="{{ route('usuarios.estado', $u) }}"
                                          @if ($u->activo) data-swal-confirm="¿Desactivar a {{ $u->nombre }}?" data-swal-texto="Ya no podrá iniciar sesión. Su historial se conserva." data-swal-boton="Sí, desactivar" data-swal-peligro @endif>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="activo" value="{{ $u->activo ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-line btn-sm">{{ $u->activo ? 'Desactivar' : 'Activar' }}</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$usuarios" nombre="usuarios" />
@endif
