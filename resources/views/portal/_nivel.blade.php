{{-- Etiqueta del nivel cualitativo (AA, AS, AE/AF, AI). $nivel: array{codigo, nombre}|null --}}
@if ($nivel)
    @php
        $tono = match ($nivel['codigo']) {
            'AA' => 'tag-ok',
            'AS' => 'tag-info',
            'AE', 'AF' => 'tag-warn',
            'AI' => 'tag-bad',
            default => 'tag-neutral',
        };
    @endphp
    <abbr class="tag {{ $tono }} portal-nivel" title="{{ $nivel['nombre'] }}">{{ $nivel['codigo'] }}</abbr>
@endif
