<span data-contadores data-todos="{{ $contadores['todos'] }}" data-vigentes="{{ $contadores['vigentes'] }}" data-anulados="{{ $contadores['anulados'] }}" hidden></span>

<div class="cobros-resumen-listado">
    <span class="field-hint">Cobrado (recibos vigentes de este filtro)</span>
    <strong class="tabular">{{ dinero($cobrado) }}</strong>
</div>

@if (! $pagos->count())
    <div class="empty">
        <strong>Sin recibos</strong>
        @if ($q !== '')
            No hay recibos que coincidan con “{{ $q }}”.
        @else
            No hay recibos en este filtro. <a href="{{ route('pagos.create') }}" class="text-azul font-semibold" data-modal-abrir="pago-buscar">Registrar pago</a>
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl cobros-tabla-fija">
            <thead>
                <tr>
                    <x-th-orden campo="numero" :orden="$orden">Recibo</x-th-orden>
                    <x-th-orden campo="fecha" :orden="$orden">Fecha</x-th-orden>
                    <th scope="col">Pagó · alumnos</th>
                    <th scope="col">Método</th>
                    <th scope="col" class="th-num">Total</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pagos as $p)
                    <tr @class(['row-off' => $p->anulado])>
                        <td><a href="{{ route('pagos.show', $p) }}" class="text-azul font-semibold tabular">{{ $p->numero_recibo }}</a></td>
                        <td>{{ $p->fecha_pago->format('d/m/Y') }}</td>
                        <td>
                            {{ $p->encargado ? $p->encargado->nombres.' '.$p->encargado->apellidos : '—' }}
                            <span class="td-sub">{{ $alumnos[$p->id] ?? '' }}</span>
                        </td>
                        <td>{{ $p->metodo->etiqueta() }}@if ($p->referencia)<span class="td-sub">{{ $p->referencia }}</span>@endif</td>
                        <td class="td-num">{{ dinero($p->total) }}</td>
                        <td>@if ($p->anulado)<span class="tag tag-neutral">Anulado</span>@else<span class="tag tag-ok">Vigente</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-paginador :p="$pagos" nombre="recibos" />
@endif
