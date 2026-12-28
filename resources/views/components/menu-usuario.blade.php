@props(['usuario'])
{{--
    Cuenta en la esquina superior derecha: iniciales (y nombre desde tablet) con menú desplegable.
    El menú nace del botón (transform-origin arriba a la derecha) y se cierra con Escape o tocando fuera.
    JS: initMenuUsuario() en resources/js/ui.js.
--}}
@php($roles = collect($usuario->listaRoles())->map->etiqueta()->join(' · ') ?: 'Sin rol')
<div class="usr" data-menu-usuario>
    <button type="button" class="usr-boton pressable" data-usr-boton aria-haspopup="menu" aria-expanded="false" aria-controls="menuUsuario">
        <span class="usr-av" aria-hidden="true">{{ $usuario->iniciales() }}</span>
        <span class="usr-nombre">{{ \Illuminate\Support\Str::before($usuario->nombre, ' ') ?: $usuario->nombre }}</span>
        <svg class="usr-flecha" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        <span class="sr-only">Cuenta de {{ $usuario->nombre }}</span>
    </button>

    <div class="usr-menu" id="menuUsuario" role="menu" aria-label="Cuenta" data-usr-menu hidden>
        <div class="usr-cab">
            <span class="usr-av usr-av-lg" aria-hidden="true">{{ $usuario->iniciales() }}</span>
            <span class="min-w-0">
                <strong class="usr-cab-nombre">{{ $usuario->nombre }}</strong>
                <span class="usr-cab-sub">{{ $usuario->correo }}</span>
                <span class="usr-cab-sub">{{ $roles }}</span>
            </span>
        </div>
        <div class="usr-tema" role="group" aria-labelledby="temaTitulo">
            <span class="usr-tema-titulo" id="temaTitulo">Tema</span>
            <div class="usr-tema-ops">
                @foreach (['sistema' => 'Sistema', 'claro' => 'Claro', 'oscuro' => 'Oscuro'] as $valor => $texto)
                    <button type="button" class="usr-tema-op pressable" role="menuitemradio" aria-checked="false" data-tema-op="{{ $valor }}">{{ $texto }}</button>
                @endforeach
            </div>
        </div>
        <a href="{{ route('contrasena.edit') }}" class="usr-item pressable" role="menuitem">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Cambiar contraseña
        </a>
        <form method="POST" action="{{ route('logout') }}" class="usr-form">
            @csrf
            <button type="submit" class="usr-item usr-salir pressable" role="menuitem">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                Cerrar sesión
            </button>
        </form>
    </div>
</div>
