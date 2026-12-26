{{--
    Cuenta de acceso de un encargado o docente.
    $usuario (Usuario|null), $correo (del expediente), $crear (URL POST), $editar (URL), $explicacion (texto), $bloqueado (motivo|null)
--}}
<section class="card card-pad" aria-labelledby="t-cuenta">
    <h2 id="t-cuenta" class="bloque-titulo">Acceso en línea</h2>

    @if ($usuario)
        <div class="cuenta-estado">
            @if (! $usuario->activo)
                <span class="tag tag-bad">Desactivada</span>
            @elseif ($usuario->debe_cambiar_contrasena)
                <span class="tag tag-warn">Clave temporal</span>
            @else
                <span class="tag tag-ok">Activa</span>
            @endif
            <span class="min-w-0">
                <strong class="block truncate">{{ $usuario->correo }}</strong>
                <span class="td-sub">{{ $usuario->ultimo_acceso ? 'Último acceso: '.$usuario->ultimo_acceso->format('d/m/Y H:i') : 'Nunca ha entrado' }}</span>
            </span>
        </div>
        <p class="field-hint mt-2">{{ $explicacion }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('usuarios.restablecer', $usuario) }}"
                  data-swal-confirm="¿Restablecer la contraseña?" data-swal-texto="Se generará una clave temporal para entregarle. Deberá cambiarla al entrar." data-swal-boton="Sí, restablecer">
                @csrf
                <button type="submit" class="btn btn-line btn-sm pressable" @disabled(! $usuario->activo)>Restablecer clave</button>
            </form>
            <form method="POST" action="{{ route('usuarios.estado', $usuario) }}"
                  @if ($usuario->activo) data-swal-confirm="¿Desactivar la cuenta?" data-swal-texto="Ya no podrá iniciar sesión. Su historial se conserva." data-swal-boton="Sí, desactivar" data-swal-peligro @endif>
                @csrf
                @method('PATCH')
                <input type="hidden" name="activo" value="{{ $usuario->activo ? 0 : 1 }}">
                <button type="submit" class="btn btn-line btn-sm pressable" @disabled(! $usuario->activo && ($bloqueado ?? null))>{{ $usuario->activo ? 'Desactivar cuenta' : 'Activar cuenta' }}</button>
            </form>
        </div>
    @elseif ($bloqueado ?? null)
        <p class="vacio-sm">{{ $bloqueado }}</p>
    @elseif (! $correo)
        <p class="vacio-sm">Sin cuenta. Para crearla, primero <a class="text-azul font-semibold" href="{{ $editar }}">agrega su correo</a>: con él iniciará sesión.</p>
    @else
        <p class="field-hint">{{ $explicacion }}</p>
        <form method="POST" action="{{ $crear }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-solid btn-sm pressable">Crear acceso en línea</button>
        </form>
    @endif
</section>
