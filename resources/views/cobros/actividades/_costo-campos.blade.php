{{-- Campos de un precio de actividad. $costo: ActividadCosto (nuevo o existente). --}}
@php
    $alcance = old('alcance', $costo->seccion_id ? 'seccion' : ($costo->grado_id ? 'grado' : 'general'));
@endphp
<div class="form-grid-2" data-cobros-alcance>
    <x-campo.seleccion name="concepto_id" label="Concepto" :opciones="$conceptos" :value="$costo->concepto_id" vacio="Elige el concepto" required
                       hint="Conceptos de tipo Actividad u Otro." />
    <x-campo.texto name="monto" label="Monto (C$)" :value="$costo->monto" inputmode="decimal" autocomplete="off" required />

    <fieldset class="field">
        <legend class="field-label mb-1.5">¿A quién se aplica?</legend>
        <div class="seg" role="radiogroup">
            @foreach (['general' => 'Todos', 'grado' => 'Un grado', 'seccion' => 'Una sección'] as $v => $t)
                <label class="seg-btn cobros-seg-radio @if ($alcance === $v) on @endif">
                    <input type="radio" name="alcance" value="{{ $v }}" class="sr-only" @checked($alcance === $v)> {{ $t }}
                </label>
            @endforeach
        </div>
        @error('alcance')<span class="field-error">{{ $message }}</span>@enderror
    </fieldset>
    <x-campo.seleccion name="sexo" label="Sexo" :opciones="$sexos" :value="$costo->sexo" vacio="Niñas y niños (mismo precio)" />

    <div data-alcance-campo="grado" @if ($alcance !== 'grado') hidden @endif>
        <x-campo.seleccion name="grado_id" label="Grado" :opciones="$grados" :value="$costo->grado_id" vacio="Elige el grado" />
    </div>
    <div data-alcance-campo="seccion" @if ($alcance !== 'seccion') hidden @endif>
        <x-campo.seleccion name="seccion_id" label="Sección" :opciones="$secciones" :value="$costo->seccion_id" vacio="{{ $secciones ? 'Elige la sección' : 'No hay secciones en este año' }}" />
    </div>
</div>
