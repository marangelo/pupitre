@props(['nombre' => '?', 'foto' => null])
{{--
    Selector de foto: el círculo es el botón. Vista previa al elegir; "Quitar" vuelve a las iniciales
    (initFotoPrevia() en personas.js). Envía "foto" (archivo) y "quitar_foto" (0/1). El slot va debajo del texto.
    El formulario necesita enctype="multipart/form-data".
--}}
<div class="foto-sel" data-foto>
    <label class="foto-sel-circulo pressable" for="f-foto" title="{{ $foto ? 'Cambiar foto' : 'Agregar foto' }}">
        @include('personas._avatar', ['nombre' => trim($nombre) ?: '?', 'foto' => $foto, 'grande' => true])
        <span class="foto-sel-camara" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
        </span>
    </label>
    <div class="min-w-0">
        <label for="f-foto" class="foto-sel-accion pressable" data-foto-texto>{{ $foto ? 'Cambiar foto' : 'Agregar foto' }}</label>
        <button type="button" class="foto-sel-quitar pressable" data-foto-quitar @unless ($foto) hidden @endunless>Quitar</button>
        <span class="field-hint block" id="f-foto-ayuda">Opcional. JPG, PNG o WebP, hasta 2 MB. Solo la ven usuarios autorizados.</span>
        @error('foto')<span class="field-error block" id="f-foto-error">{{ $message }}</span>@enderror
        {{ $slot }}
    </div>
    <input id="f-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
           aria-describedby="f-foto-ayuda @error('foto') f-foto-error @enderror" @error('foto') aria-invalid="true" @enderror>
    <input type="hidden" name="quitar_foto" value="0" data-foto-quitar-valor>
</div>