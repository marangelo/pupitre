@php
    $C = \App\Enums\Moneda::Cordobas;
    $U = \App\Enums\Moneda::Dolares;
    $filtros = ['todas' => 'Todas', 'abiertas' => 'Abiertas', 'por_revisar' => 'Por revisar', 'revisadas' => 'Revisadas'];
@endphp
<x-layouts.app title="Cierres de caja" :sub="$admin ? 'Todas las cajas: lo esperado contra lo contado. El administrador revisa cada cierre' : 'Tus cajas: lo esperado contra lo contado'" section="caja">
    <x-slot:actions>
        <a href="{{ route('caja.index') }}" class="btn btn-solid">Mi caja</a>
    </x-slot:actions>

    <div class="card">
        <header class="cobros-card-head">
            <nav class="seg" aria-label="Filtrar cierres">
                @foreach ($filtros as $k => $t)
                    <a href="{{ route('caja.historial', $k === 'todas' ? [] : ['f' => $k]) }}" @class(['seg-btn', 'on' => $filtro === $k]) @if ($filtro === $k) aria-current="page" @endif>{{ $t }}</a>
                @endforeach
            </nav>
        </header>
        @if ($turnos->isEmpty())
            <div class="empty"><strong>No hay cajas aquí</strong>Cuando se abra y cierre una caja aparecerá en esta lista.</div>
        @else
            <div class="tbl-box">
                <table class="tbl">
                    <thead><tr>
                        <th scope="col">Apertura</th>
                        @if ($admin)<th scope="col">Cajera</th>@endif
                        <th scope="col" class="th-num">Recibos</th>
                        <th scope="col" class="th-num">Cobrado</th>
                        <th scope="col" class="th-num">Diferencia C$</th>
                        <th scope="col" class="th-num">Diferencia US$</th>
                        <th scope="col">Estado</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($turnos as $t)
                            @php
                                $difs = $t->cerrado_en ? ['NIO' => round((float) $t->contado_cordobas - (float) $t->esperado_cordobas, 2), 'USD' => round((float) $t->contado_dolares - (float) $t->esperado_dolares, 2)] : null;
                            @endphp
                            <tr>
                                <td><a href="{{ route('caja.show', $t) }}" class="text-azul font-semibold">{{ $t->abierto_en->format('d/m/Y h:i a') }}</a>
                                    @if ($t->cerrado_en)<span class="td-sub">cerró {{ $t->cerrado_en->format($t->cerrado_en->isSameDay($t->abierto_en) ? 'h:i a' : 'd/m/Y h:i a') }}</span>@endif</td>
                                @if ($admin)<td>{{ $t->usuario->nombre }}</td>@endif
                                <td class="td-num">{{ $t->recibos }}</td>
                                <td class="td-num">{{ dinero($t->total) }}</td>
                                @foreach (['NIO' => $C, 'USD' => $U] as $k => $m)
                                    <td class="td-num">
                                        @if (! $difs)—
                                        @elseif ($difs[$k] == 0)<span class="td-sub">Cuadra</span>
                                        @elseif ($difs[$k] < 0)<span class="text-danger font-semibold">−{{ $m->formato(abs($difs[$k])) }}</span>
                                        @else<span class="font-semibold">+{{ $m->formato($difs[$k]) }}</span>@endif
                                    </td>
                                @endforeach
                                <td>
                                    @if (! $t->cerrado_en)<span class="tag tag-info">Abierta</span>
                                    @elseif ($t->revisado_en)<span class="tag tag-ok">Revisada</span>
                                    @else<span class="tag tag-warn">Por revisar</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($turnos->hasPages())
                <nav class="caja-paginas" aria-label="Páginas">
                    <span class="td-sub">{{ $turnos->firstItem() }}–{{ $turnos->lastItem() }} de {{ $turnos->total() }}</span>
                    <span class="flex gap-2">
                        @if ($turnos->previousPageUrl())<a href="{{ $turnos->previousPageUrl() }}" class="btn btn-line btn-sm">← Anteriores</a>@endif
                        @if ($turnos->nextPageUrl())<a href="{{ $turnos->nextPageUrl() }}" class="btn btn-line btn-sm">Siguientes →</a>@endif
                    </span>
                </nav>
            @endif
        @endif
    </div>
</x-layouts.app>
