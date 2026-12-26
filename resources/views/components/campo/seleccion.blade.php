@props(['name', 'label', 'opciones' => [], 'value' => null, 'vacio' => null, 'hint' => null, 'required' => false])
{{--
    Lista desplegable. $opciones: [valor => texto]. $vacio: texto de la opción vacía (null = sin opción vacía).
    <x-campo.seleccion name="grado_id" label="Grado" :opciones="$grados" :value="$seccion->grado_id" vacio="Elige un grado" required />
--}}
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $clave = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($clave);
    $actual = (string) old($clave, $value instanceof \BackedEnum ? $value->value : $value);
    $describe = trim(($hint ? "{$id}-ayuda " : '').($error ? "{$id}-error" : ''));
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'input input-select']) }} @required($required)
            @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
        @if ($vacio !== null)<option value="">{{ $vacio }}</option>@endif
        @foreach ($opciones as $valor => $texto)
            <option value="{{ $valor }}" @selected($actual === (string) $valor)>{{ $texto }}</option>
        @endforeach
    </select>
    @if ($hint)<span class="field-hint" id="{{ $id }}-ayuda">{{ $hint }}</span>@endif
    @if ($error)<span class="field-error" id="{{ $id }}-error">{{ $error }}</span>@endif
</div>
