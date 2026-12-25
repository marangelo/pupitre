<x-layouts.acceso title="Iniciar sesión">
    <h1 class="acceso-titulo">Iniciar sesión</h1>
    <p class="acceso-sub">Entra con el correo que te dio el colegio.</p>

    <form method="POST" action="{{ route('login.store') }}" class="grid gap-4" novalidate>
        @csrf
        <label class="field">
            <span class="field-label">Correo</span>
            <input class="input" type="email" name="correo" value="{{ old('correo') }}" autocomplete="username" inputmode="email" autofocus required
                   @error('correo') aria-invalid="true" aria-describedby="error-correo" @enderror>
            @error('correo')<span class="field-error" id="error-correo">{{ $message }}</span>@enderror
        </label>

        <label class="field">
            <span class="field-label">Contraseña</span>
            <input class="input" type="password" name="contrasena" autocomplete="current-password" required
                   @error('contrasena') aria-invalid="true" aria-describedby="error-contrasena" @enderror>
            @error('contrasena')<span class="field-error" id="error-contrasena">{{ $message }}</span>@enderror
        </label>

        <button type="submit" class="btn btn-solid">Entrar</button>
        <p class="field-hint text-center">¿Olvidaste tu contraseña? Pide al administrador que la restablezca.</p>
    </form>
</x-layouts.acceso>
