{{--
    Elegir sección mostrando el cupo ("quedan N cupos"). Las llenas se ven pero no se pueden elegir.
    $secciones: de Cupos::delAnio(). $actual: id de la sección actual (se omite). $name: nombre del campo.
    $sugerida: id que viene marcado (opcional).
--}}
@php
    $error = $errors->first($name);
    $elegida = (string) old($name, $sugerida ?? '');
@endphp
<fieldset class="field">
    <legend class="field-label mb-1.5">Sección <span class="text-danger" aria-hidden="true">*</span></legend>
    <div class="mat-secciones" @if ($error) aria-describedby="error-{{ $name }}" @endif>
        @foreach ($secciones as $s)
            @continue($actual === $s->id)
            @php($lleno = $s->disponibles === 0)
            <label @class(['mat-seccion', 'lleno' => $lleno])>
                <input type="radio" name="{{ $name }}" value="{{ $s->id }}" @checked($elegida === (string) $s->id) @disabled($lleno) required>
                <span class="mat-seccion-nombre">{{ $s->grado->nombre }} {{ $s->nombre }}@if (isset($sugerida) && $sugerida === $s->id) <span class="mat-sugerida">Sugerida</span>@endif</span>
                <span class="mat-seccion-cupo">
                    @if ($lleno)
                        Llena · cupo {{ $s->cupo_maximo }}
                    @else
                        Quedan <span class="num">{{ $s->disponibles }}</span> {{ $s->disponibles === 1 ? 'cupo' : 'cupos' }}
                    @endif
                </span>
            </label>
        @endforeach
    </div>
    @if ($error)<span class="field-error" id="error-{{ $name }}">{{ $error }}</span>@endif
</fieldset>
