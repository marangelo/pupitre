@php($nuevo = ! $usuario->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo usuario' : 'Editar usuario'" :sub="$nuevo ? 'Se generará una clave temporal para entregarle; la cambiará al entrar' : $usuario->correo" section="usuarios">
    <div class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('usuarios.store') : route('usuarios.update', $usuario) }}" class="form-grid" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <label class="field">
                <span class="field-label">Nombre</span>
                <input class="input" name="nombre" value="{{ old('nombre', $usuario->nombre) }}" maxlength="150" required autofocus
                       @error('nombre') aria-invalid="true" aria-describedby="error-nombre" @enderror>
                @error('nombre')<span class="field-error" id="error-nombre">{{ $message }}</span>@enderror
            </label>

            <label class="field">
                <span class="field-label">Correo</span>
                <input class="input" type="email" name="correo" value="{{ old('correo', $usuario->correo) }}" maxlength="150" required autocomplete="off"
                       aria-describedby="ayuda-correo @error('correo') error-correo @enderror" @error('correo') aria-invalid="true" @enderror>
                <span class="field-hint" id="ayuda-correo">Con este correo inicia sesión.</span>
                @error('correo')<span class="field-error" id="error-correo">{{ $message }}</span>@enderror
            </label>

            <fieldset class="field">
                <legend class="field-label mb-1.5">Roles</legend>
                @php($marcados = old('roles', $elegidos))
                <div class="grid gap-2">
                    @foreach ($roles as $rol)
                        <label class="check">
                            <input type="checkbox" name="roles[]" value="{{ $rol->value }}" @checked(in_array($rol->value, $marcados, true))>
                            <span>
                                <strong class="text-ink block text-[14px]">{{ $rol->etiqueta() }}</strong>
                                <span class="field-hint">{{ $rol === \App\Enums\Rol::Administrador ? 'Configura todo: matrículas, secciones, docentes, precios y usuarios.' : 'Registra pagos y consulta saldos.' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('roles')<span class="field-error">{{ $message }}</span>@enderror
                <span class="field-hint mt-1">Las cuentas de docentes y encargados se crearán desde su expediente.</span>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-solid">{{ $nuevo ? 'Crear usuario' : 'Guardar cambios' }}</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-line">Cancelar</a>
            </div>
        </form>
    </div>
</x-layouts.app>
