<span data-contadores @foreach ($contadores as $k => $n) data-{{ $k }}="{{ $n }}" @endforeach hidden></span>

@if (! $periodos->count())
    <div class="empty">
        @if ($q !== '' || $f !== 'todos')
            <strong>Sin resultados</strong>
            No hay años lectivos que coincidan con la búsqueda o el filtro.
        @else
            <strong>Aún no hay años lectivos</strong>
            Crea el primero para poder abrir secciones y matricular.
            <div class="mt-3"><a href="{{ route('periodos.create') }}" class="btn btn-solid btn-sm pressable">Crear año lectivo</a></div>
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl aca-tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Año</x-th-orden>
                    <x-th-orden campo="inicio" :orden="$orden">Fechas</x-th-orden>
                    <th scope="col" class="th-num">Nota mínima</th>
                    <th scope="col">Estructura</th>
                    <th scope="col" class="th-num">Secciones</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($periodos as $p)
                    @php($estado = $p->estado())
                    <tr>
                        <td>
                            <a href="{{ route('periodos.show', $p) }}" class="aca-link"><strong class="num text-[16px]">{{ $p->nombre }}</strong></a>
                            <span class="td-sub">
                                <span @class(['tag', 'tag-ok' => $estado === 'en_curso', 'tag-info' => $estado === 'proximo', 'tag-neutral' => $estado === 'terminado'])>{{ ['en_curso' => 'En curso', 'proximo' => 'Próximo', 'terminado' => 'Terminado'][$estado] }}</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap">{{ $p->fecha_inicio->format('d/m/Y') }} – {{ $p->fecha_fin->format('d/m/Y') }}</td>
                        <td class="td-num num">{{ rtrim(rtrim($p->nota_minima, '0'), '.') }}</td>
                        <td>
                            @if ($p->semestres_count)
                                <span class="tag tag-ok">{{ $p->semestres_count }} semestres</span>
                            @else
                                <span class="tag tag-warn">Sin semestres</span>
                            @endif
                            @unless ($p->componentes_nota_count)
                                <span class="tag tag-warn">Sin componentes</span>
                            @endunless
                        </td>
                        <td class="td-num num">{{ number_format($p->secciones_count) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('periodos.show', $p) }}" class="btn btn-line btn-sm pressable" aria-label="Abrir el año {{ $p->nombre }}">Abrir</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$periodos" nombre="años" />
@endif
