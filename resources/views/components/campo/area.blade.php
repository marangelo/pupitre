@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'rows' => 3])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $error = $errors->first($name);
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'input input-area']) }} @required($required)
              @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ old($name, $value) }}</textarea>
    @if ($hint)<span class="field-hint">{{ $hint }}</span>@endif
    @if ($error)<span class="field-error" id="{{ $id }}-error">{{ $error }}</span>@endif
</div>
