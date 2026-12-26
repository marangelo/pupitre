{{--
    Campos de un precio de actividad, en pasos: cobro → monto → a quién → (opcional) niñas/niños.
    $costo: ActividadCosto (nuevo o existente). $conceptos: [id => nombre] de tipo Actividad u Otro.
    Sin conceptos se escribe el nombre del cobro (concepto_nuevo) y se crea al guardar.
--}}
@php
    $alcance = old('alcance', $costo->seccion_id ? 'seccion' : ($costo->grado_id ? 'grado' : 'general'));
    $unico = count($conceptos) === 1 && ! $costo->exists ? array_key_first($conceptos) : null;
    $porSexo = (bool) old('sexo', $costo->sexo?->value);
@endphp
<div class="precio-form" data-cobros-alcance>
    {{-- 1. El cobro --}}
    @if (! $conceptos)
        <x-campo.texto name="concepto_nuevo" label="Nombre del cobro" :value="old('concepto_nuevo', $nombreSugerido ?? null)" maxlength="100" required
                       hint="Así sale en el estado de cuenta y en el recibo." placeholder="Ej.: Libros" />
    @elseif ($unico)
        <input type="hidden" name="concepto_id" value="{{ $unico }}">
        <div class="field">
            <span class="field-label">Cobro</span>
            <span class="precio-cobro">{{ $conceptos[$unico] }}</span>
        </div>
    @else
        <x-campo.seleccion name="concepto_id" label="Cobro" :opciones="$conceptos" :value="$costo->concepto_id" vacio="Elige el cobro" required />
    @endif

    {{-- 2. El monto --}}
    @php($errMonto = $errors->first('monto'))
    <div class="field">
        <label class="field-label" for="f-monto">Monto <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="precio-monto @if ($errMonto) is-error @endif">
            <span aria-hidden="true">C$</span>
            <input id="f-monto" name="monto" value="{{ old('monto', $costo->monto) }}" inputmode="decimal" autocomplete="off" placeholder="0.00" required
                   @if ($errMonto) aria-invalid="true" aria-describedby="f-monto-error" @endif>
        </div>
        @if ($errMonto)<span class="field-error" id="f-monto-error">{{ $errMonto }}</span>@endif
    </div>

    {{-- 3. A quién --}}
    <fieldset class="field">
        <legend class="field-label mb-1.5">¿A quién se le cobra este precio?</legend>
        <div class="precio-alcances">
            @foreach ([
                'general' => ['Todos los alumnos', 'El mismo precio para todos'],
                'grado' => ['Un grado', 'Si cada grado paga distinto'],
                'seccion' => ['Una sección', 'Solo para una sección'],
            ] as $v => [$t, $d])
                <label class="precio-alcance">
                    <input type="radio" name="alcance" value="{{ $v }}" @checked($alcance === $v)>
                    <strong>{{ $t }}</strong>
                    <span>{{ $d }}</span>
                </label>
            @endforeach
        </div>
        @error('alcance')<span class="field-error">{{ $message }}</span>@enderror
    </fieldset>
    <div data-alcance-campo="grado" @if ($alcance !== 'grado') hidden @endif>
        <x-campo.seleccion name="grado_id" label="Grado" :opciones="$grados" :value="$costo->grado_id" vacio="Elige el grado" />
    </div>
    <div data-alcance-campo="seccion" @if ($alcance !== 'seccion') hidden @endif>
        <x-campo.seleccion name="seccion_id" label="Sección" :opciones="$secciones" :value="$costo->seccion_id" vacio="{{ $secciones ? 'Elige la sección' : 'No hay secciones en este año' }}" />
    </div>

    {{-- 4. Poco común: precio distinto para niñas y niños --}}
    <details class="mas-opciones" @if ($porSexo || $errors->has('sexo')) open @endif>
        <summary>Precio distinto para niñas y niños</summary>
        <div class="mt-3">
            <x-campo.seleccion name="sexo" label="Este precio es solo para" :opciones="$sexos" :value="$costo->sexo" vacio="Niñas y niños (mismo precio)"
                               hint="Agrega otro precio para el otro grupo." />
        </div>
    </details>
</div>