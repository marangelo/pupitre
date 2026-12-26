@php($err = fn (string $c) => is_int($i) ? $errors->first("niveles.{$i}.{$c}") : null)
<div class="aca-niv-fila" data-aca-fila>
    <label class="field aca-niv-cod">
        <span class="field-label">Código</span>
        <input class="input" name="niveles[{{ $i }}][codigo]" value="{{ $n['codigo'] ?? '' }}" maxlength="5" placeholder="AA" autocapitalize="characters" @if ($err('codigo')) aria-invalid="true" @endif>
        @if ($e = $err('codigo'))<span class="field-error">{{ $e }}</span>@endif
    </label>
    <label class="field aca-niv-nom">
        <span class="field-label">Nombre</span>
        <input class="input" name="niveles[{{ $i }}][nombre]" value="{{ $n['nombre'] ?? '' }}" maxlength="50" placeholder="Aprendizaje Avanzado" @if ($err('nombre')) aria-invalid="true" @endif>
        @if ($e = $err('nombre'))<span class="field-error">{{ $e }}</span>@endif
    </label>
    <label class="field aca-niv-num">
        <span class="field-label">Desde</span>
        <input class="input num" type="number" name="niveles[{{ $i }}][minimo]" value="{{ $n['minimo'] ?? '' }}" min="0" max="100" step="1" inputmode="numeric" data-aca-min @if ($err('minimo')) aria-invalid="true" @endif>
        @if ($e = $err('minimo'))<span class="field-error">{{ $e }}</span>@endif
    </label>
    <label class="field aca-niv-num">
        <span class="field-label">Hasta</span>
        <input class="input num" type="number" name="niveles[{{ $i }}][maximo]" value="{{ $n['maximo'] ?? '' }}" min="0" max="100" step="1" inputmode="numeric" data-aca-max @if ($err('maximo')) aria-invalid="true" @endif>
        @if ($e = $err('maximo'))<span class="field-error">{{ $e }}</span>@endif
    </label>
    <button type="button" class="icon-btn aca-comp-quitar pressable" data-aca-quitar aria-label="Quitar nivel" hidden>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
</div>
