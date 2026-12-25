{{-- Foto o iniciales. $nombre, $foto (URL protegida o null). --}}
@php
    $partes = preg_split('/\s+/', trim($nombre), -1, PREG_SPLIT_NO_EMPTY);
    $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '?', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
@endphp
<span class="persona-av {{ $grande ?? false ? 'persona-av-xl' : '' }}" aria-hidden="true">
    @if ($foto)
        <img src="{{ $foto }}" alt="" loading="lazy" decoding="async">
    @else
        {{ $iniciales }}
    @endif
</span>
