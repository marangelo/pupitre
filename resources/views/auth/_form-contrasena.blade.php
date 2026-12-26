<form method="POST" action="{{ route('contrasena.update') }}" class="grid gap-4" novalidate>
    @csrf
    @method('PUT')
    {{-- La primera vez (clave temporal) no se pide la anterior: acaba de entrar con ella y suele olvidarse. --}}
    @unless ($obligatorio)
        <x-campo.clave name="actual" label="Contraseña actual" autofocus />
    @endunless

    <x-campo.clave name="nueva" label="Nueva contraseña" autocomplete="new-password" :autofocus="$obligatorio" hint="Mínimo 8 caracteres, con letras y números." />
    <x-campo.clave name="nueva_confirmation" label="Repite la nueva contraseña" autocomplete="new-password" />

    <div class="form-actions">
        <button type="submit" class="btn btn-solid">Guardar contraseña</button>
    </div>
</form>
