@php($nuevo = ! $alumno->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo alumno' : 'Editar alumno'"
               :sub="$nuevo ? 'Primero búscalo: el alumno se registra una sola vez y cada año se matricula' : $alumno->apellidos.', '.$alumno->nombres"
               section="alumnos">
    <a href="{{ $nuevo ? route('alumnos.index') : route('alumnos.show', $alumno) }}" class="volver pressable">← Volver</a>

    @if ($nuevo)
        {{-- Paso 1: buscar antes de registrar (regla de matrícula). --}}
        <section class="card card-pad mb-4" data-coincidencias data-endpoint="{{ route('alumnos.coincidencias') }}" aria-labelledby="t-buscar">
            <h2 id="t-buscar" class="paso-titulo"><span class="paso-n" aria-hidden="true">1</span> ¿Ya está registrado?</h2>
            <form method="GET" action="{{ route('alumnos.create') }}" role="search" class="mt-3">
                <label class="search-box">
                    <span class="sr-only">Buscar por documento, código o apellido</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $q }}" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="Documento, código o apellido…" @if (! $errors->any()) autofocus @endif>
                </label>
            </form>
            <div class="mt-3" data-coincidencias-lista aria-live="polite">
                @include('personas.alumnos._coincidencias', ['q' => $q !== '' ? $q : (string) old('apellidos', ''), 'coincidencias' => $coincidencias])
            </div>
        </section>
    @endif

    <section class="card card-pad" aria-labelledby="t-datos">
        @if ($nuevo)
            <h2 id="t-datos" class="paso-titulo mb-4"><span class="paso-n" aria-hidden="true">2</span> Datos del alumno</h2>
        @endif

        <form method="POST" action="{{ $nuevo ? route('alumnos.store') : route('alumnos.update', $alumno) }}" enctype="multipart/form-data" class="form-grid form-ancho" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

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
                <x-campo.texto name="codigo" label="Código" :value="$alumno->codigo" maxlength="20" required autocomplete="off" hint="Código interno del colegio." />
                <x-campo.texto name="documento" label="Documento" :value="$alumno->documento" maxlength="30" autocomplete="off" hint="Cédula o partida de nacimiento. Evita registros dobles." />
            </div>
            <div class="form-grid-2">
                <x-campo.texto name="nombres" label="Nombres" :value="$alumno->nombres" maxlength="100" required autocomplete="off" />
                <x-campo.texto name="apellidos" label="Apellidos" :value="$alumno->apellidos" maxlength="100" required autocomplete="off" />
            </div>
            <div class="form-grid-2">
                <x-campo.texto name="fecha_nacimiento" type="date" label="Fecha de nacimiento" :value="$alumno->fecha_nacimiento" required :max="now()->subDay()->toDateString()" />
                <x-campo.seleccion name="sexo" label="Sexo" :opciones="$sexos" :value="$alumno->sexo" vacio="Elige" required />
            </div>
            <x-campo.texto name="direccion" label="Dirección" :value="$alumno->direccion" maxlength="255" autocomplete="off" />

            <h3 class="form-seccion">Foto <span class="field-hint inline">(opcional)</span></h3>
            <div class="foto-campo" data-foto>
                @include('personas._avatar', ['nombre' => ($alumno->nombres ?? '?').' '.($alumno->apellidos ?? ''), 'foto' => $alumno->foto_ruta ? route('alumnos.foto', $alumno) : null, 'grande' => true])
                <div class="field min-w-0 flex-1">
                    <label class="field-label" for="f-foto">Elegir imagen</label>
                    <input id="f-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="input input-file"
                           aria-describedby="f-foto-ayuda @error('foto') f-foto-error @enderror" @error('foto') aria-invalid="true" @enderror>
                    <span class="field-hint" id="f-foto-ayuda">JPG, PNG o WebP de hasta 2 MB. Se guarda en privado: solo la ven usuarios autorizados.</span>
                    @error('foto')<span class="field-error" id="f-foto-error">{{ $message }}</span>@enderror
                    @if ($alumno->foto_ruta)
                        <x-campo.casilla name="quitar_foto" label="Quitar la foto actual" />
                    @endif
                </div>
            </div>

            <x-form-acciones :guardar="$nuevo ? 'Registrar alumno' : 'Guardar cambios'" :cancelar="$nuevo ? route('alumnos.index') : route('alumnos.show', $alumno)" />
        </form>
    </section>
</x-layouts.app>
