{{--
    Tabla de cargos con saldo (filas de App\Servicios\Cobros\Saldos::consultaCargos).
    $cargos, $conPagos (ids con pagos vigentes), $esAdmin.
--}}
@php
    $estados = ['pendiente' => ['Pendiente', 'tag-info'], 'vencido' => ['Vencido', 'tag-bad'], 'pagado' => ['Pagado', 'tag-ok'], 'anulado' => ['Anulado', 'tag-neutral']];
@endphp
<div class="tbl-box">
    <table class="tbl cobros-cargos">
        <thead>
            <tr>
                <th scope="col">Cargo</th>
                <th scope="col" class="th-num">Monto</th>
                <th scope="col" class="th-num">Descuento</th>
                <th scope="col" class="th-num">Pagado</th>
                <th scope="col" class="th-num">Saldo</th>
                <th scope="col">Vence</th>
                <th scope="col">Estado</th>
                @if ($esAdmin)<th scope="col" class="no-print"><span class="sr-only">Acciones</span></th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($cargos as $c)
                @php([$texto, $clase] = $estados[$c->estado])
                <tr @class(['row-off' => $c->anulado, 'row-bad' => $c->estado === 'vencido'])>
                    <td>
                        <strong>{{ $c->descripcion ?: $c->concepto }}</strong>
                        <span class="td-sub">{{ $c->concepto }}@if ($c->actividad) · {{ $c->actividad }}@endif · emitido {{ \Illuminate\Support\Carbon::parse($c->fecha_emision)->format('d/m/Y') }}</span>
                    </td>
                    <td class="td-num">{{ dinero($c->monto) }}</td>
                    <td class="td-num">{{ (float) $c->descuento > 0 ? dinero($c->descuento) : '—' }}</td>
                    <td class="td-num">{{ dinero($c->pagado) }}</td>
                    <td class="td-num"><strong>{{ $c->anulado ? '—' : dinero(max(0, (float) $c->saldo)) }}</strong></td>
                    <td data-v="{{ $c->fecha_vencimiento }}">{{ \Illuminate\Support\Carbon::parse($c->fecha_vencimiento)->format('d/m/Y') }}</td>
                    <td><span class="tag {{ $clase }}">{{ $texto }}</span></td>
                    @if ($esAdmin)
                        <td class="no-print">
                            @unless ($c->anulado)
                                <div class="flex justify-end">
                                    <button type="button" class="btn btn-line btn-sm" data-cobros-abrir="ajuste-{{ $c->id }}">Ajustar</button>
                                </div>
                                <dialog id="ajuste-{{ $c->id }}" class="cobros-dialogo" aria-labelledby="ajuste-{{ $c->id }}-t" @if ((int) old('cargo_form') === (int) $c->id) data-abrir-al-cargar @endif>
                                    <div class="cobros-dialogo-panel">
                                        <header class="mb-3">
                                            <h2 id="ajuste-{{ $c->id }}-t" class="cobros-h2">{{ $c->descripcion ?: $c->concepto }}</h2>
                                            <p class="field-hint">Monto {{ dinero($c->monto) }} · pagado {{ dinero($c->pagado) }} · saldo {{ dinero($c->saldo) }}</p>
                                        </header>
                                        <form method="POST" action="{{ route('cuentas.descuento', $c->id) }}" class="grid gap-3" novalidate>
                                            @csrf
                                            <input type="hidden" name="cargo_form" value="{{ $c->id }}">
                                            <x-campo.texto name="descuento" label="Descuento (beca o rebaja)" :value="(int) old('cargo_form') === (int) $c->id ? null : $c->descuento" inputmode="decimal" autocomplete="off"
                                                           hint="Entre C$0.00 y el monto del cargo. 0 quita el descuento." />
                                            <button type="submit" class="btn btn-solid">Aplicar descuento</button>
                                        </form>
                                        <hr class="border-line my-4">
                                        @if (in_array((int) $c->id, $conPagos, true))
                                            <p class="field-hint">No se puede anular: tiene pagos aplicados. Anula primero esos recibos.</p>
                                        @else
                                            <form method="POST" action="{{ route('cuentas.anular', $c->id) }}" class="grid gap-3" novalidate
                                                  data-swal-confirm="¿Anular este cargo?" data-swal-texto="Deja de contar en el saldo. No se borra: queda en el historial." data-swal-boton="Sí, anular" data-swal-peligro>
                                                @csrf
                                                <input type="hidden" name="cargo_form" value="{{ $c->id }}">
                                                <x-campo.texto name="motivo" label="Motivo de la anulación" maxlength="100" required />
                                                <button type="submit" class="btn btn-danger">Anular cargo</button>
                                            </form>
                                        @endif
                                        <div class="mt-4 flex justify-end">
                                            <button type="button" class="btn btn-line" data-cobros-cerrar>Cerrar</button>
                                        </div>
                                    </div>
                                </dialog>
                            @endunless
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
