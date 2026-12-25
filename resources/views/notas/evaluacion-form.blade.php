@php
    $nueva = ! $evaluacion->exists;
    $clase = $asignacion->materia->nombre.' · '.$asignacion->seccion->grado->nombre.' '.$asignacion->seccion->nombre;
    $volver = route('notas.planilla', [$asignacion, 'corte' => $evaluacion->corte_id]);
    $opcionesCorte = $cortes->filter(fn ($c) => ! $c->cerrado || $c->id === $evaluacion->corte_id)
        ->mapWithKeys(fn ($c) => [$c->id => 'Corte '.$c->numero.($c->cerrado ? ' (cerrado)' : '')])->all();
@endphp
<x-layouts.app :title="$nueva ? 'Nueva evaluación' : 'Editar evaluación'" :sub="$clase" section="notas">
    <p class="mb-3"><a href="{{ $volver }}" class="text-azul font-semibold">← Volver a la planilla</a></p>

    <div class="card card-pad">
        <form method="POST" action="{{ $nueva ? route('notas.evaluaciones.store', $asignacion) : route('notas.evaluaciones.update', $evaluacion) }}" class="form-grid" novalidate>
            @csrf
            @unless ($nueva) @method('PUT') @endunless

            @if ($nueva && $evaluacion->nombre === 'Acumulativo')
                <div class="alerta alerta-info" role="note">
                    <strong>Acumulativo con el total.</strong> Una sola evaluación de 100 puntos: escribe en la planilla el total acumulado de cada alumno (tareas, asignaciones, participación) sobre 100.
                </div>
            @endif

            <x-campo.texto name="nombre" label="Nombre" :value="$evaluacion->nombre" maxlength="100" required autofocus hint="Ej.: Tarea 1, Exposición, Examen." />

            <div class="form-grid-2">
                <x-campo.seleccion name="componente_id" label="Suma a" :opciones="$componentes->mapWithKeys(fn ($k) => [$k->id => $k->nombre.' ('.cantidad($k->porcentaje).'%)'])->all()" :value="$evaluacion->componente_id" required />
                <x-campo.seleccion name="corte_id" label="Corte" :opciones="$opcionesCorte" :value="$evaluacion->corte_id" required />
            </div>

            <div class="form-grid-2">
                <x-campo.texto name="puntaje_maximo" label="Puntaje máximo" :value="$evaluacion->puntaje_maximo === null ? null : cantidad($evaluacion->puntaje_maximo)" inputmode="decimal" autocomplete="off" required
                               hint="Puntos que vale. Ej.: una tarea de 10 puntos." />
                <x-campo.texto name="fecha" label="Fecha" type="date" :value="$evaluacion->fecha" hint="Opcional." />
            </div>

            @if ($calificadas)
                <p class="field-hint">Ya tiene {{ $calificadas }} {{ $calificadas === 1 ? 'nota puesta' : 'notas puestas' }}. Si cambias el puntaje máximo, la nota del corte se recalcula.</p>
            @endif

            <x-form-acciones :guardar="$nueva ? 'Crear evaluación' : 'Guardar cambios'" :cancelar="$volver" />
        </form>
    </div>

    @unless ($nueva)
        <form method="POST" action="{{ route('notas.evaluaciones.destroy', $evaluacion) }}" class="mt-4 flex justify-end"
              data-swal-confirm="¿Borrar «{{ $evaluacion->nombre }}»?"
              data-swal-texto="{{ $calificadas ? "Se borrarán también sus {$calificadas} ".($calificadas === 1 ? 'nota' : 'notas').'. No se puede deshacer.' : 'No tiene notas puestas.' }}"
              data-swal-boton="Sí, borrar" data-swal-peligro>
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Borrar evaluación</button>
        </form>
    @endunless
</x-layouts.app>
