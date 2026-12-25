@php($volver = route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id]))
<x-layouts.app title="Historial de docentes" :sub="$seccion->grado->nombre.' '.$seccion->nombre.' · '.$seccion->periodo->nombre" section="asignaciones">
    <x-slot:actions>
        <a href="{{ $volver }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <h2 class="form-seccion mb-3 border-0 pt-0">Docente guía</h2>
    <div class="card mb-6">
        @if ($guias->isEmpty())
            <div class="empty"><strong>Sin guías registrados</strong></div>
        @else
            <div class="tbl-box">
                <table class="tbl mat-tbl">
                    <thead><tr><th scope="col">Docente</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Motivo de salida</th></tr></thead>
                    <tbody>
                        @foreach ($guias as $g)
                            <tr @class(['row-off' => $g->fecha_fin && $g->fecha_fin->lt(today())])>
                                <td><strong>{{ $g->docente->nombres }} {{ $g->docente->apellidos }}</strong></td>
                                <td class="whitespace-nowrap">{{ $g->fecha_inicio->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap">{{ $g->fecha_fin?->format('d/m/Y') ?? 'Actual' }}</td>
                                <td>{{ $g->motivo_fin }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <h2 class="form-seccion mb-3 border-0 pt-0">Docentes por materia</h2>
    <div class="card">
        @if ($asignaciones->isEmpty())
            <div class="empty"><strong>Sin asignaciones registradas</strong></div>
        @else
            <div class="tbl-box">
                <table class="tbl mat-tbl">
                    <thead><tr><th scope="col">Materia</th><th scope="col">Docente</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Motivo de salida</th></tr></thead>
                    <tbody>
                        @foreach ($asignaciones as $a)
                            <tr @class(['row-off' => $a->fecha_fin && $a->fecha_fin->lt(today())])>
                                <td><strong>{{ $a->materia->nombre }}</strong></td>
                                <td>{{ $a->docente->nombres }} {{ $a->docente->apellidos }}</td>
                                <td class="whitespace-nowrap">{{ $a->fecha_inicio->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap">{{ $a->fecha_fin?->format('d/m/Y') ?? 'Actual' }}</td>
                                <td>{{ $a->motivo_fin }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
