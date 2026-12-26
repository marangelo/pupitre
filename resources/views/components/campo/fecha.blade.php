@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'min' => null, 'max' => null, 'compacto' => false])
{{--
    Campo de fecha con el calendario propio del sistema (resources/js/fecha.js). Reemplaza a <input type="date">.
    <x-campo.fecha name="fecha_matricula" label="Fecha de matrícula" :value="$m->fecha_matricula" required :max="now()" />

    Se escribe dd/mm/aaaa o se elige en el calendario (panel junto al campo en escritorio; hoja inferior en teléfono).
    El formulario envía `name` en formato Y-m-d (input oculto), igual que el input nativo.
    $min / $max: fecha o texto Y-m-d. $compacto: sin etiqueta visible ni ayuda (para barras de filtros).
    Los atributos extra (form, data-*) van al input oculto, que es el que dispara `change`.
--}}
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $clave = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($clave);
    $iso = fn ($f) => $f instanceof \DateTimeInterface ? $f->format('Y-m-d') : ($f ?: null);
    $valor = $iso(old($clave, $value));
    $mostrar = $valor && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m) ? "{$m[3]}/{$m[2]}/{$m[1]}" : '';
    $describe = trim(($hint ? "{$id}-ayuda " : '').($error ? "{$id}-error" : ''));
@endphp
<div @class(['field' => ! $compacto, 'fecha-campo', 'fecha-compacto' => $compacto]) data-fecha>
    <label @class(['field-label' => ! $compacto, 'sr-only' => $compacto]) for="{{ $id }}">{{ $label }}@if ($required && ! $compacto) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <div class="fecha-control">
        <input id="{{ $id }}" type="text" class="input fecha-texto" value="{{ $mostrar }}"
               placeholder="dd/mm/aaaa" inputmode="numeric" autocomplete="off" maxlength="10" spellcheck="false"
               data-fecha-texto @required($required)
               @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif>
        <button type="button" class="fecha-boton pressable" data-fecha-abrir aria-label="Abrir calendario: {{ $label }}" aria-haspopup="dialog" aria-expanded="false">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="17" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/></svg>
        </button>
        <input type="hidden" name="{{ $name }}" value="{{ $valor }}" data-fecha-valor
               @if ($iso($min)) data-min="{{ $iso($min) }}" @endif @if ($iso($max)) data-max="{{ $iso($max) }}" @endif
               @if (! $required) data-opcional @endif data-etiqueta="{{ $label }}" {{ $attributes }}>
    </div>
    @if ($hint && ! $compacto)<span class="field-hint" id="{{ $id }}-ayuda">{{ $hint }}</span>@endif
    @if ($error)<span class="field-error" id="{{ $id }}-error">{{ $error }}</span>@endif
</div>
