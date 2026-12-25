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

            {{-- Foto: el círculo es el botón. Vista previa al elegir; "Quitar" vuelve a las iniciales. --}}
            <div class="foto-sel" data-foto>
                @php($fotoUrl = $alumno->foto_ruta ? route('alumnos.foto', $alumno) : null)
                <label class="foto-sel-circulo pressable" for="f-foto" title="{{ $fotoUrl ? 'Cambiar foto' : 'Agregar foto' }}">
                    @include('personas._avatar', ['nombre' => trim(($alumno->nombres ?? '').' '.($alumno->apellidos ?? '')) ?: '?', 'foto' => $fotoUrl, 'grande' => true])
                    <span class="foto-sel-camara" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                    </span>
                </label>
                <div class="min-w-0">
                    <label for="f-foto" class="foto-sel-accion pressable" data-foto-texto>{{ $fotoUrl ? 'Cambiar foto' : 'Agregar foto' }}</label>
                    <button type="button" class="foto-sel-quitar pressable" data-foto-quitar @unless ($fotoUrl) hidden @endunless>Quitar</button>
                    <span class="field-hint block" id="f-foto-ayuda">Opcional. JPG, PNG o WebP, hasta 2 MB. Solo la ven usuarios autorizados.</span>
                    @error('foto')<span class="field-error block" id="f-foto-error">{{ $message }}</span>@enderror
                    {{-- El código lo genera el sistema (config personas.codigo_alumno): no se escribe. --}}
                    <p class="foto-sel-codigo">
                        @if ($nuevo)
                            Código: <span class="num">{{ $codigoSiguiente }}</span> <span class="field-hint inline">(se asigna al registrar)</span>
                        @else
                            Código: <span class="num">{{ $alumno->codigo }}</span>
                        @endif
                    </p>
                </div>
                <input id="f-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                       aria-describedby="f-foto-ayuda @error('foto') f-foto-error @enderror" @error('foto') aria-invalid="true" @enderror>
                <input type="hidden" name="quitar_foto" value="0" data-foto-quitar-valor>
            </div>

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
