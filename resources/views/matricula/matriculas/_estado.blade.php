{{-- Etiqueta de estado de una matrícula. @include('matricula.matriculas._estado', ['estado' => $m->estado]) --}}
@php
    $clase = match ($estado) {
        \App\Enums\EstadoMatricula::Pendiente => 'tag-warn',
        \App\Enums\EstadoMatricula::Activa => 'tag-ok',
        \App\Enums\EstadoMatricula::Retirada => 'tag-bad',
        default => 'tag-neutral',
    };
@endphp
<span class="tag {{ $clase }}">{{ $estado->etiqueta() }}</span>
