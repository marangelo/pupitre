<form method="POST" action="{{ route('contrasena.update') }}" class="grid gap-4" novalidate>
    @csrf
    @method('PUT')
    <label class="field">
        <span class="field-label">{{ $obligatorio ? 'Contraseña temporal' : 'Contraseña actual' }}</span>
        <input class="input" type="password" name="actual" autocomplete="current-password" required autofocus
               @error('actual') aria-invalid="true" aria-describedby="error-actual" @enderror>
        @error('actual')<span class="field-error" id="error-actual">{{ $message }}</span>@enderror
    </label>

    <label class="field">
        <span class="field-label">Nueva contraseña</span>
        <input class="input" type="password" name="nueva" autocomplete="new-password" required aria-describedby="ayuda-nueva @error('nueva') error-nueva @enderror"
               @error('nueva') aria-invalid="true" @enderror>
        <span class="field-hint" id="ayuda-nueva">Mínimo 8 caracteres, con letras y números.</span>
        @error('nueva')<span class="field-error" id="error-nueva">{{ $message }}</span>@enderror
    </label>

    <label class="field">
        <span class="field-label">Repite la nueva contraseña</span>
        <input class="input" type="password" name="nueva_confirmation" autocomplete="new-password" required>
    </label>

    <div class="form-actions">
        <button type="submit" class="btn btn-solid">Guardar contraseña</button>
    </div>
</form>
