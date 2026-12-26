{{--
    Ventana "Vincular": busca a la persona, se elige con un toque y se completa el vínculo.
    $desde: 'encargado' (se busca un alumno) o 'alumno' (se busca un encargado). $alumno / $encargado: el de la página.
    JS: initVincular() en resources/js/modulos/personas.js.
--}}
@php
    $esAlumno = $desde === 'alumno';
    $conErrores = $errors->any() && old('_modal') === 'vincular';
    $elegidoId = $conErrores ? old($esAlumno ? 'encargado_id' : 'alumno_id') : null;
@endphp
<x-modal id="vincular" :titulo="$esAlumno ? 'Vincular encargado' : 'Vincular alumno'"
         :sub="$esAlumno ? 'A '.$alumno->nombres.' '.$alumno->apellidos : 'A '.$encargado->nombres.' '.$encargado->apellidos" :abrir="$conErrores">
    <form method="POST" action="{{ route('vinculos.store') }}" class="form-grid" novalidate data-vincular
          data-endpoint="{{ $esAlumno ? route('alumnos.vincular', $alumno) : route('encargados.vincular', $encargado) }}">
        @csrf
        <input type="hidden" name="_modal" value="vincular">
        <input type="hidden" name="volver" value="{{ $desde }}">
        @if ($esAlumno)
            <input type="hidden" name="alumno_id" value="{{ $alumno->id }}">
            <input type="hidden" name="encargado_id" value="{{ $elegidoId }}" data-vincular-id>
        @else
            <input type="hidden" name="encargado_id" value="{{ $encargado->id }}">
            <input type="hidden" name="alumno_id" value="{{ $elegidoId }}" data-vincular-id>
        @endif

        {{-- Paso 1: buscar y elegir --}}
        <div data-vincular-buscar @if ($elegidoId) hidden @endif>
            <label class="search-box vincular-busqueda">
                <span class="sr-only">Buscar</span>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" autocomplete="off" spellcheck="false" enterkeyhint="search" data-vincular-q
                       placeholder="{{ $esAlumno ? 'Nombre, cédula o teléfono…' : 'Nombre, código o cédula…' }}">
            </label>
            <div class="vincular-resultados" data-vincular-resultados aria-live="polite">
                <p class="field-hint">{{ $esAlumno ? 'Escribe el nombre, la cédula o el teléfono del encargado.' : 'Escribe el nombre, el código o la cédula del alumno.' }}</p>
            </div>
            @if ($esAlumno)
                <p class="field-hint mt-3">¿No está registrado? <a class="text-azul font-semibold" href="{{ route('encargados.create', ['alumno' => $alumno->id]) }}">Registrar encargado nuevo</a></p>
            @endif
        </div>

        {{-- Paso 2: la persona elegida y los datos del vínculo --}}
        <div class="form-grid" data-vincular-datos @unless ($elegidoId) hidden @endunless>
            <div class="vincular-elegido">
                <span class="persona-av" aria-hidden="true" data-vincular-av>{{ $conErrores ? mb_strtoupper(mb_substr((string) old('_nombre'), 0, 1)) : '' }}</span>
                <span class="min-w-0 flex-1">
                    <strong class="block truncate" data-vincular-nombre>{{ $conErrores ? old('_nombre') : '' }}</strong>
                    <span class="td-sub" data-vincular-detalle>{{ $conErrores ? old('_detalle') : '' }}</span>
                </span>
                <button type="button" class="btn btn-line btn-sm pressable" data-vincular-cambiar>Cambiar</button>
                <input type="hidden" name="_nombre" value="{{ $conErrores ? old('_nombre') : '' }}" data-vincular-nombre-valor>
                <input type="hidden" name="_detalle" value="{{ $conErrores ? old('_detalle') : '' }}" data-vincular-detalle-valor>
            </div>
            @error($esAlumno ? 'encargado_id' : 'alumno_id')<div class="alerta" role="alert">{{ $message }}</div>@enderror
            @include('personas.vinculos._campos', ['prefijo' => 'nv', 'parentesco' => $conErrores ? old('parentesco') : null, 'esPrincipal' => $conErrores && old('es_principal'), 'acceso' => $conErrores ? (bool) old('acceso_en_linea') : true])
        </div>

        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-solid pressable" data-vincular-enviar @unless ($elegidoId) disabled @endunless>Vincular</button>
        </div>
    </form>
</x-modal>
