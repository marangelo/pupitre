@php($nuevo = ! $alumno->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo alumno' : 'Editar alumno'"
               :sub="$nuevo ? 'Se registra una sola vez; cada año se matricula' : $alumno->apellidos.', '.$alumno->nombres"
               section="alumnos">
    <a href="{{ $nuevo ? route('alumnos.index') : route('alumnos.show', $alumno) }}" class="volver pressable">← Volver</a>

    <section class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('alumnos.store') : route('alumnos.update', $alumno) }}" enctype="multipart/form-data" class="persona-form" novalidate
              @if ($nuevo) data-coincidencias data-endpoint="{{ route('alumnos.coincidencias', ['aviso' => 1]) }}" @endif>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless
            @if ($nuevo && ($matricular ?? old('matricular')))<input type="hidden" name="matricular" value="{{ $matricular ?? old('matricular') }}">@endif

            <x-foto-sel :nombre="($alumno->nombres ?? '').' '.($alumno->apellidos ?? '')" :foto="$alumno->foto_ruta ? route('alumnos.foto', $alumno) : null">
                {{-- El código lo genera el sistema (config personas.codigo_alumno): no se escribe. --}}
                <p class="foto-sel-codigo">
                    @if ($nuevo)
                        Código: <span class="num">{{ $codigoSiguiente }}</span> <span class="field-hint inline">(se asigna al registrar)</span>
                    @else
                        Código: <span class="num">{{ $alumno->codigo }}</span>
                    @endif
                </p>
            </x-foto-sel>

            <div class="persona-campos">
            @error('confirmar_duplicado')
                <div class="alerta" role="alert">
                    <p>{{ $message }}</p>
                    <label class="check mt-2">
                        <input type="checkbox" name="confirmar_duplicado" value="1">
                        <span><strong class="text-ink block text-[14px]">Es otra persona: registrarlo de todos modos</strong></span>
                    </label>
                </div>
            @enderror

            <div class="form-grid-2">
                <x-campo.texto name="nombres" label="Nombres" :value="$alumno->nombres" maxlength="100" required autocomplete="off" :autofocus="$nuevo && ! $errors->any()" />
                <x-campo.texto name="apellidos" label="Apellidos" :value="$alumno->apellidos" maxlength="100" required autocomplete="off" data-coincidencias-campo />
            </div>

            @if ($nuevo)
                {{-- Aviso discreto: solo aparece si ya hay alguien con ese apellido o documento. --}}
                <div data-coincidencias-lista aria-live="polite"></div>
            @endif

            <div class="persona-fila-4">
            <div class="form-grid-2">
                <x-campo.fecha name="fecha_nacimiento" label="Fecha de nacimiento" :value="$alumno->fecha_nacimiento" required :max="now()->subDay()->toDateString()" />
                <x-campo.seleccion name="sexo" label="Sexo" :opciones="$sexos" :value="$alumno->sexo" vacio="Elige" required />
            </div>
            <div class="form-grid-2">
                <x-campo.texto name="documento" label="Cédula o partida" :value="$alumno->documento" maxlength="30" autocomplete="off" hint="Opcional." data-coincidencias-campo />
            </div>
            </div>
            <x-campo.texto name="direccion" label="Dirección" :value="$alumno->direccion" maxlength="255" autocomplete="off" hint="Opcional." />

            <x-form-acciones :guardar="$nuevo ? 'Registrar alumno' : 'Guardar cambios'" :cancelar="$nuevo ? route('alumnos.index') : route('alumnos.show', $alumno)" />
            </div>
        </form>
    </section>
</x-layouts.app>
