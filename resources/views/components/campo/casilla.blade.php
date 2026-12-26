@props(['name', 'label', 'checked' => false, 'hint' => null])
{{-- Sí/No. Envía 0 si no se marca (input oculto), así $request->boolean() siempre tiene valor. --}}
@php($error = $errors->first($name))
<div class="field">
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="check">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes }}>
        <span>
            <strong class="text-ink block text-[14px]">{{ $label }}</strong>
            @if ($hint)<span class="field-hint">{{ $hint }}</span>@endif
        </span>
    </label>
    @if ($error)<span class="field-error">{{ $error }}</span>@endif
</div>
