@php($nombre = $encargado->nombres.' '.$encargado->apellidos)
<x-layouts.app title="Encargado" :sub="$nombre" section="encargados">
    <x-slot:actions>
        <a href="{{ route('encargados.edit', $encargado) }}" class="btn btn-line pressable">Editar</a>
    </x-slot:actions>

    <a href="{{ route('encargados.index') }}" class="volver pressable">← Encargados</a>

    <div class="expediente">
        <section class="card card-pad ficha" aria-label="Resumen">
            @include('personas._avatar', ['nombre' => $nombre, 'foto' => null, 'grande' => true])
            <div class="min-w-0 flex-1">
                <h2 class="ficha-nombre">{{ $nombre }}</h2>
                <p class="ficha-sub">{{ $encargado->documento ?: 'Sin documento' }}</p>
            </div>
        </section>

        <section class="card card-pad" aria-labelledby="t-contacto">
            <h2 id="t-contacto" class="bloque-titulo">Contacto</h2>
            <dl class="datos">
                <div><dt>Teléfono</dt><dd><a class="text-azul num" href="tel:{{ preg_replace('/[^0-9+]/', '', $encargado->telefono) }}">{{ $encargado->telefono }}</a></dd></div>
                <div><dt>Correo</dt><dd>{{ $encargado->correo ?: '—' }}</dd></div>
                <div><dt>Documento</dt><dd>{{ $encargado->documento ?: '—' }}</dd></div>
            </dl>
        </section>

        @include('personas._cuenta', [
            'usuario' => $encargado->usuario,
            'correo' => $encargado->correo,
            'crear' => route('encargados.cuenta', $encargado),
            'editar' => route('encargados.edit', $encargado),
            'explicacion' => $conAcceso
                ? "Al entrar verá solo a sus hijos con acceso en línea marcado ({$conAcceso} de {$encargado->alumnos->count()})."
                : 'Al entrar verá solo a los hijos con acceso en línea marcado. Ahora no tiene ninguno.',
        ])

        <section class="card card-pad expediente-ancho" aria-labelledby="t-alumnos">
            <div class="bloque-head">
                <h2 id="t-alumnos" class="bloque-titulo">Alumnos a su cargo</h2>
                <button type="button" class="btn btn-solid btn-sm pressable" data-modal-abrir="vincular">Vincular alumno</button>
            </div>
            @if ($encargado->alumnos->isEmpty())
                <p class="vacio-sm">No tiene alumnos vinculados.</p>
            @else
                <ul class="lista-personas">
                    @foreach ($encargado->alumnos as $a)
                        <li @class(['row-off' => ! $a->activo])>
                            <a href="{{ route('alumnos.show', $a) }}" class="persona-celda min-w-0 flex-1">
                                @include('personas._avatar', ['nombre' => $a->nombres.' '.$a->apellidos, 'foto' => null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $a->nombres }} {{ $a->apellidos }}</strong>
                                    <span class="td-sub">{{ ucfirst($a->pivot->parentesco) }} · <span class="num">{{ $a->codigo }}</span></span>
                                </span>
                            </a>
                            <span class="flex flex-wrap gap-1">
                                @if ($a->pivot->es_principal)<span class="tag tag-info">Principal</span>@endif
                                @if ($a->pivot->acceso_en_linea)
                                    <span class="tag tag-ok">Ve en línea</span>
                                @else
                                    <span class="tag tag-neutral">Sin acceso en línea</span>
                                @endif
                            </span>
                            <span class="flex gap-2">
                                <button type="button" class="btn btn-line btn-sm pressable" aria-label="Editar vínculo con {{ $a->nombres }}" data-modal-abrir="editar-vinculo" data-editar-vinculo
                                        data-accion="{{ route('vinculos.update', [$a, $encargado]) }}" data-titulo="{{ $encargado->nombres }} {{ $encargado->apellidos }} · {{ $a->nombres }} {{ $a->apellidos }}"
                                        data-parentesco="{{ $a->pivot->parentesco }}" data-principal="{{ (int) $a->pivot->es_principal }}" data-acceso="{{ (int) $a->pivot->acceso_en_linea }}">Editar</button>
                                <form method="POST" action="{{ route('vinculos.destroy', [$a, $encargado]) }}"
                                      data-swal-confirm="¿Desvincular a {{ $a->nombres }}?" data-swal-texto="{{ $nombre }} dejará de verlo en línea. El alumno no se borra." data-swal-boton="Sí, desvincular" data-swal-peligro>
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="volver" value="encargado">
                                    <button type="submit" class="btn btn-line btn-sm pressable">Quitar</button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($encargado->alumnos->isEmpty() && ! $encargado->usuario)
            <section class="expediente-ancho">
                <form method="POST" action="{{ route('encargados.destroy', $encargado) }}"
                      data-swal-confirm="¿Eliminar a {{ $nombre }}?" data-swal-texto="Solo es posible porque no tiene alumnos, recibos ni cuenta. No se puede deshacer." data-swal-boton="Sí, eliminar" data-swal-peligro>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-line btn-sm text-danger pressable">Eliminar encargado</button>
                </form>
            </section>
        @endif
    </div>
    @include('personas.vinculos._modal', ['desde' => 'encargado', 'alumno' => null, 'encargado' => $encargado])
    @include('personas.vinculos._modal-editar', ['volver' => 'encargado'])
</x-layouts.app>
