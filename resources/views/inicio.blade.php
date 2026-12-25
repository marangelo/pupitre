@php
    // Datos de la portada. Si la base no responde, la página se dibuja igual.
    try {
        $totalUsuarios = \App\Models\Usuario::where('activo', true)->count();
        $tablas = count(\Illuminate\Support\Facades\Schema::getTableListing());
        $conexion = true;
    } catch (\Throwable $e) {
        $totalUsuarios = $tablas = 0;
        $conexion = false;
    }
@endphp
<x-layouts.app title="Inicio" :sub="'Hola, '.auth()->user()->nombre" section="inicio">
    @if (auth()->user()->tieneRol('administrador'))
        <x-slot:actions>
            <a href="{{ route('usuarios.index') }}" class="btn btn-solid">Ver usuarios</a>
        </x-slot:actions>
    @endif

    <div class="kpis">
        <div class="kpi">
            <div class="kpi-label">Base de datos</div>
            <div class="kpi-value">{{ $conexion ? 'En línea' : 'Sin conexión' }}</div>
            <div class="kpi-sub">{{ config('database.connections.'.config('database.default').'.database') }} · {{ number_format($tablas) }} tablas</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Usuarios activos</div>
            <div class="kpi-value">{{ number_format($totalUsuarios) }}</div>
            <div class="kpi-sub">Cuentas que pueden iniciar sesión</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Ejemplo de monto</div>
            <div class="kpi-value">{{ dinero(1234.5) }}</div>
            <div class="kpi-sub">helper dinero()</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Hoy</div>
            <div class="kpi-value">{{ now()->day }}</div>
            <div class="kpi-sub first-letter:uppercase">{{ fecha_larga(now()) }}</div>
        </div>
    </div>

    {{-- Muestrario: los mismos componentes del Cotizador, listos para copiar. --}}
    <div class="card card-pad mt-4">
        <h2 class="text-ink text-[17px] font-bold">Componentes</h2>
        <p class="text-ink-soft mt-1 text-[14px]">Botones, etiquetas, avisos y confirmaciones con SweetAlert2, y el calendario en panel inferior.</p>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-solid">Primario</button>
            <button type="button" class="btn btn-line">Secundario</button>
            <button type="button" class="btn btn-danger">Peligro</button>
            <button type="button" class="btn btn-line btn-sm">Pequeño</button>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <span class="tag tag-ok">Correcto</span>
            <span class="tag tag-warn">Atención</span>
            <span class="tag tag-bad">Error</span>
            <span class="tag tag-info">Info</span>
            <span class="tag tag-neutral">Neutral</span>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-line" data-demo-toast="success">Aviso de éxito</button>
            <button type="button" class="btn btn-line" data-demo-toast="error">Aviso de error</button>
            <form data-swal-confirm="¿Continuar con la acción?" data-swal-texto="Ejemplo de confirmación (no hace nada)." data-swal-boton="Sí, continuar" data-demo-confirm>
                <button type="submit" class="btn btn-line">Confirmación</button>
            </form>
            <button type="button" class="btn btn-line" data-demo-fecha>
                Elegir fecha: <span data-demo-fecha-texto class="font-bold">ninguna</span>
            </button>
        </div>
    </div>

    <x-calendario marca="data-demo-sheet" titulo="Fecha de ejemplo" :quitar="true" />
</x-layouts.app>
