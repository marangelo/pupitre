@if ($obligatorio)
    {{-- Clave temporal: pantalla aparte, sin menú, hasta que la cambie. --}}
    <x-layouts.acceso title="Cambiar contraseña">
        <h1 class="acceso-titulo">Crea tu contraseña</h1>
        <p class="acceso-sub">Entraste con una contraseña temporal. Elige una nueva para continuar.</p>
        @include('auth._form-contrasena')
        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="field-hint underline">Salir</button>
        </form>
    </x-layouts.acceso>
@else
    <x-layouts.app title="Cambiar contraseña" sub="La usarás la próxima vez que inicies sesión">
        <div class="card card-pad">
            <div class="form-grid">
                @include('auth._form-contrasena')
            </div>
        </div>
    </x-layouts.app>
@endif
