{{-- Panel de inicio: un bloque por cada rol del usuario (datos de InicioController). --}}
@php
    $saludo = match (true) {
        now()->hour < 12 => 'Buenos días',
        now()->hour < 18 => 'Buenas tardes',
        default => 'Buenas noches',
    };
    $nombre = \Illuminate\Support\Str::before($usuario->nombre, ' ');
@endphp
<x-layouts.app title="Inicio" :sub="$saludo.', '.$nombre.' · '.($periodo ? 'Año lectivo '.$periodo->nombre : 'Aún no hay año lectivo')" section="inicio">

    @if ($admin)
        @php($hechos = count(array_filter($admin['pasos'], fn ($p) => $p['hecho'])))
        <section aria-labelledby="t-anio">
            <h2 id="t-anio" class="sr-only">Resumen del año</h2>
            <div class="kpis">
                <a class="kpi pressable" href="{{ Route::has('matriculas.index') ? route('matriculas.index') : '#' }}">
                    <div class="kpi-label">Alumnos matriculados</div>
                    <div class="kpi-value num">{{ number_format($admin['cifras']['matriculados']) }}</div>
                    <div class="kpi-sub">Matrículas activas del año</div>
                </a>
                <a class="kpi pressable" href="{{ Route::has('secciones.index') ? route('secciones.index') : '#' }}">
                    <div class="kpi-label">Secciones</div>
                    <div class="kpi-value num">{{ number_format($admin['cifras']['secciones']) }}</div>
                    <div class="kpi-sub">{{ number_format($admin['cifras']['docentes']) }} docentes activos</div>
                </a>
                <a class="kpi pressable" href="{{ Route::has('cortes.index') ? route('cortes.index') : '#' }}">
                    <div class="kpi-label">Cortes abiertos</div>
                    <div class="kpi-value num">{{ $admin['cortesAbiertos'] }}<span class="text-ink-soft text-[0.55em] font-semibold"> / 4</span></div>
                    <div class="kpi-sub">Los padres ven las notas al cerrar</div>
                </a>
                <a class="kpi pressable" href="{{ Route::has('cuentas.index') ? route('cuentas.index') : '#' }}">
                    <div class="kpi-label">Saldo vencido</div>
                    <div class="kpi-value num {{ $admin['cifras']['vencido'] > 0 ? 'text-carmesi' : '' }}">{{ dinero($admin['cifras']['vencido']) }}</div>
                    <div class="kpi-sub">Pendiente total: {{ dinero($admin['cifras']['saldo']) }}</div>
                </a>
            </div>
        </section>

        @if ($hechos < count($admin['pasos']))
            <section class="card card-pad mt-4" aria-labelledby="t-pasos">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="t-pasos" class="text-ink text-[17px] font-bold">Primeros pasos</h2>
                    <span class="text-ink-soft num text-[14px] font-semibold">{{ $hechos }} de {{ count($admin['pasos']) }}</span>
                </div>
                <p class="text-ink-soft mt-1 text-[14px]">Lo que falta para dejar listo el año. Cada paso se marca solo cuando está hecho.</p>
                <div class="pasos-barra mt-3" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($admin['pasos']) }}" aria-valuenow="{{ $hechos }}" aria-label="Avance de primeros pasos">
                    <span style="width: {{ round($hechos / max(1, count($admin['pasos'])) * 100) }}%"></span>
                </div>
                <ol class="pasos mt-4">
                    @foreach ($admin['pasos'] as $i => $paso)
                        <li>
                            <a href="{{ route($paso['ruta']) }}" class="paso pressable {{ $paso['hecho'] ? 'is-hecho' : '' }}">
                                <span class="paso-marca" aria-hidden="true">
                                    @if ($paso['hecho'])
                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    @else
                                        {{ $i + 1 }}
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <strong>{{ $paso['texto'] }}</strong>
                                    <span class="paso-ayuda">{{ $paso['ayuda'] }}</span>
                                </span>
                                <span class="sr-only">{{ $paso['hecho'] ? '(hecho)' : '(pendiente)' }}</span>
                                <span class="paso-ir" aria-hidden="true">›</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    @endif

    @if ($caja)
        <section class="card card-pad mt-4" aria-labelledby="t-caja">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="t-caja" class="text-ink text-[17px] font-bold">Caja de hoy</h2>
                    <p class="text-ink-soft mt-1 text-[14px]"><span class="num text-ink text-[22px] font-bold">{{ dinero($caja['total']) }}</span> en {{ $caja['recibos'] }} {{ $caja['recibos'] === 1 ? 'recibo' : 'recibos' }} · {{ fecha_larga(now()) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (Route::has('pagos.create'))<a href="{{ route('pagos.create') }}" class="btn btn-solid pressable" data-modal-abrir="pago-buscar">Registrar pago</a>@endif
                    @if (Route::has('cuentas.index'))<a href="{{ route('cuentas.index') }}" class="btn btn-line pressable">Estado de cuenta</a>@endif
                </div>
            </div>
        </section>
    @endif

    @if ($docente)
        <section class="card card-pad mt-4" aria-labelledby="t-docente">
            <h2 id="t-docente" class="text-ink text-[17px] font-bold">Mis clases</h2>
            @if ($docente['sinFicha'])
                <p class="text-ink-soft mt-1 text-[14px]">Tu cuenta aún no está vinculada a una ficha de docente. Pide al administrador que la vincule.</p>
            @else
                <p class="text-ink-soft mt-1 text-[14px]">
                    {{ $docente['clases'] }} {{ $docente['clases'] === 1 ? 'clase' : 'clases' }} en {{ $docente['secciones'] }} {{ $docente['secciones'] === 1 ? 'sección' : 'secciones' }}@if ($docente['guia']) · guía de {{ $docente['guia'] }} {{ $docente['guia'] === 1 ? 'sección' : 'secciones' }}@endif
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if (Route::has('notas.index'))<a href="{{ route('notas.index') }}" class="btn btn-solid pressable">Poner notas</a>@endif
                    @if ($docente['guia'] && Route::has('asistencias.index'))<a href="{{ route('asistencias.index') }}" class="btn btn-line pressable">Asistencia</a>@endif
                </div>
            @endif
        </section>
    @endif

    @if (! $admin && ! $caja && ! $docente)
        <div class="card card-pad">
            <p class="text-ink-soft text-[15px]">Tu cuenta no tiene secciones asignadas todavía. Si crees que es un error, avisa al administrador del colegio.</p>
        </div>
    @endif

    @if (Route::has('pagos.create') && $caja)
        @include('cobros.pagos._modal-buscar')
    @endif
</x-layouts.app>
