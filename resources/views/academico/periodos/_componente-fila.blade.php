@php
    $eNombre = is_int($i) ? $errors->first("componentes.{$i}.nombre") : null;
    $ePorc = is_int($i) ? $errors->first("componentes.{$i}.porcentaje") : null;
    $usado = ! empty($f['usado']);
@endphp
<div class="aca-comp-fila" data-aca-fila>
    @if (! empty($f['id']))<input type="hidden" name="componentes[{{ $i }}][id]" value="{{ $f['id'] }}">@endif
    <label class="field">
        <span class="field-label">Componente</span>
        <input class="input" name="componentes[{{ $i }}][nombre]" value="{{ $f['nombre'] ?? '' }}" maxlength="50" placeholder="Ej.: Acumulativo" @if ($eNombre) aria-invalid="true" @endif>
        @if ($eNombre)<span class="field-error">{{ $eNombre }}</span>@endif
    </label>
    <label class="field aca-comp-porc">
        <span class="field-label">%</span>
        <input class="input num" type="number" name="componentes[{{ $i }}][porcentaje]" value="{{ $f['porcentaje'] ?? '' }}" min="0.01" max="100" step="0.01" inputmode="decimal" data-aca-porcentaje @if ($ePorc) aria-invalid="true" @endif>
        @if ($ePorc)<span class="field-error">{{ $ePorc }}</span>@endif
    </label>
    @if ($usado)
        <span class="aca-comp-nota" title="Ya tiene evaluaciones: no se puede quitar">En uso</span>
    @else
        <button type="button" class="icon-btn aca-comp-quitar pressable" data-aca-quitar aria-label="Quitar componente" hidden>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    @endif
</div>
