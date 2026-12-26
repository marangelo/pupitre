<span data-contadores data-todos="{{ $contadores['todos'] }}" data-con_saldo="{{ $contadores['con_saldo'] }}" data-vencidos="{{ $contadores['vencidos'] }}" data-al_dia="{{ $contadores['al_dia'] }}" hidden></span>

@if ($encargados->isNotEmpty())
    <div class="cobros-familias">
        <span class="field-hint">Familias:</span>
        @foreach ($encargados as $e)
            <a href="{{ route('cuentas.encargado', ['encargado' => $e->id, 'periodo' => $periodoId]) }}" class="chip">{{ $e->nombres }} {{ $e->apellidos }}</a>
        @endforeach
    </div>
@endif

@if (! $filas->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay alumnos ni encargados que coincidan con “{{ $q }}”@if ($f !== 'todos') en este filtro @endif.
        @elseif ($f !== 'todos')
            No hay alumnos en este filtro.
        @else
            Aún no hay alumnos matriculados en este año.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl cobros-tabla-fija">
            <thead>
                <tr>
                    <x-th-orden campo="alumno" :orden="$orden">Alumno</x-th-orden>
                    <th scope="col" class="th-num">Cargado</th>
                    <th scope="col" class="th-num">Pagado</th>
                    <x-th-orden campo="saldo" :orden="$orden" class="th-num">Saldo</x-th-orden>
                    <x-th-orden campo="vencido" :orden="$orden" class="th-num">Vencido</x-th-orden>
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $r)
                    <tr @class(['row-bad' => (float) $r->vencido > 0])>
                        <td>
                            <a href="{{ route('cuentas.alumno', ['alumno' => $r->alumno_id, 'matricula' => $r->matricula_id]) }}" class="text-ink hover:text-azul font-semibold">{{ $r->apellidos }}, {{ $r->nombres }}</a>
                            <span class="td-sub">{{ $r->grado }} {{ $r->seccion }} · {{ $r->codigo }}</span>
                        </td>
                        <td class="td-num">{{ dinero($r->cargado) }}</td>
                        <td class="td-num">{{ dinero($r->pagado) }}</td>
                        <td class="td-num"><strong>{{ dinero($r->saldo) }}</strong></td>
                        <td class="td-num">{{ (float) $r->vencido > 0 ? dinero($r->vencido) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-paginador :p="$filas" nombre="alumnos" />
@endif
