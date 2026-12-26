@props(['name', 'label', 'hint' => null, 'autocomplete' => 'current-password', 'autofocus' => false])
{{--
    Campo de contraseña con botón de ojo para mostrarla u ocultarla (initClaves() en ui.js).
    Sin JavaScript queda como un campo de contraseña normal.
--}}
@php
    $id = 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $describe = trim(($hint ? $id.'-ayuda ' : '').($errors->has($name) ? $id.'-error' : ''));
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}</label>
    <div class="clave-control">
        <input id="{{ $id }}" class="input clave-input" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required
               spellcheck="false" autocapitalize="off" @if ($autofocus) autofocus @endif
               @if ($describe) aria-describedby="{{ $describe }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes }}>
        <button type="button" class="clave-ver" data-clave-ver aria-controls="{{ $id }}" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña">
            <svg class="clave-ojo" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="clave-ojo-tachado" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M6.61 6.61A18.4 18.4 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="m2 2 20 20"/></svg>
        </button>
    </div>
    @if ($hint)<span class="field-hint" id="{{ $id }}-ayuda">{{ $hint }}</span>@endif
    @error($name)<span class="field-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
