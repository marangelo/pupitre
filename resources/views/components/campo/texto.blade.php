@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'required' => false, 'id' => null])
{{--
    Campo de texto con etiqueta, ayuda y error de validación.
    <x-campo.texto name="nombres" label="Nombres" :value="$alumno->nombres" required />
    Atributos extra (maxlength, inputmode, autocomplete…) pasan al <input>.
--}}
@php
    $id = $id ?? 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $clave = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($clave);
    $describe = trim(($hint ? "{$id}-ayuda " : '').($error ? "{$id}-error" : ''));
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($clave, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value) }}"
           {{ $attributes->merge(['class' => 'input']) }} @required($required)
           @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
    @if ($hint)<span class="field-hint" id="{{ $id }}-ayuda">{{ $hint }}</span>@endif
    @if ($error)<span class="field-error" id="{{ $id }}-error">{{ $error }}</span>@endif
</div>
