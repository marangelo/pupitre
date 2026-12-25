@if ($contadores)
    <span data-contadores data-todos="{{ $contadores['todos'] }}" data-verificados="{{ $contadores['verificados'] }}" data-pendientes="{{ $contadores['pendientes'] }}" hidden></span>
@endif

@if ($error)
    <div class="empty">
        <strong>Sin conexión a la base de datos</strong>
        No se pudo consultar MySQL. Revisa que WAMP esté encendido y los datos DB_* del .env.
    </div>
@elseif (! $usuarios->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay usuarios que coincidan con “{{ $q }}”@if ($f !== 'todos') en este filtro @endif.
        @else
            Aún no hay usuarios. Corre <code>php artisan db:seed</code> para cargar datos de ejemplo.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Nombre</x-th-orden>
                    <x-th-orden campo="email" :orden="$orden">Correo</x-th-orden>
                    <th scope="col">Estado</th>
                    <x-th-orden campo="creado" :orden="$orden">Creado</x-th-orden>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $u)
                    <tr>
                        <td>
                            <strong>{{ $u->name }}</strong>
                            <span class="td-sub num">#{{ $u->id }}</span>
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>
                            @if ($u->email_verified_at)
                                <span class="tag tag-ok">Verificado</span>
                            @else
                                <span class="tag tag-warn">Pendiente</span>
                            @endif
                        </td>
                        <td>{{ fecha_corta($u->created_at) }}</td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('usuarios.destroy', $u) }}"
                                  data-swal-confirm="¿Eliminar a {{ $u->name }}?" data-swal-texto="Esta acción no se puede deshacer." data-swal-boton="Sí, eliminar" data-swal-peligro>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-line btn-sm" aria-label="Eliminar a {{ $u->name }}">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$usuarios" nombre="usuarios" />
@endif
