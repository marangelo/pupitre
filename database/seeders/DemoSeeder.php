<?php

namespace Database\Seeders;

use App\Enums\EstadoMatricula;
use App\Enums\Rol;
use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ConceptoCobro;
use App\Models\Docente;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Usuario;
use App\Servicios\Cobros\CatalogoCobros;
use App\Servicios\Cobros\GeneradorCargos;
use App\Servicios\Cobros\MatriculaAnticipada;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Datos de DEMOSTRACIÓN, todos inventados (nombres combinados al azar, teléfonos 0000-…, correos
 * @ejemplo.test): tres años lectivos (2024, 2025 y 2026) para probar el sistema con volumen.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 *  - 12 docentes (9 maestros de aula de Inicial y Primaria, 3 de Secundaria) y 1 cajera, con cuenta.
 *    La clave temporal se genera al correr y se muestra una sola vez; se cambia al entrar.
 *  - 12–15 alumnos por sección. Cada año pasan al grado siguiente, Noveno egresa y entran nuevos.
 *  - Cobros: matrícula, papelería y libros al inicio del año; mensualidad de enero a diciembre;
 *    paseos, ferias y el desfile de septiembre, que cambian cada año. Todo pagado.
 *  - Matrícula 2027 anticipada lista en 2026 (precio un 5 % mayor), sin cobrar: caja ya la ofrece.
 *  - Notas de los 4 cortes (2 acumulativos de 35 pts + examen de 30) y asistencia; 2024 y 2025 cerrados.
 *
 * No toca lo que ya existe: usa los grados, materias, escalas y conceptos de la base, y el año 2026,
 * sus secciones y sus matrículas (no les agrega notas ni cargos). No corre en producción ni dos veces.
 * Nunca usar datos reales aquí: hay datos de menores.
 */
class DemoSeeder extends Seeder
{
    private const MARCA = 'DEMO-D01';

    /** Precio de la matrícula 2027 que se cobra por adelantado en 2026 (un 5 % más que la de 2026). */
    private const MATRICULA_2027 = 1575;

    /** Año => [inicio, fin, mensualidad, papelería, matrícula, libros, actividades [nombre, fecha, tipo, monto, ¿todos?]] */
    private const ANIOS = [
        2024 => ['2024-01-29', '2024-11-27', 830, 450, 1350, 2075, [
            ['Paseo a la playa', '2024-03-22', 650, false],
            ['Feria científica', '2024-08-16', 150, true],
            ['Desfile patrio', '2024-09-14', 450, true],
        ]],
        2025 => ['2025-01-27', '2025-11-26', 875, 475, 1425, 2185, [
            ['Paseo al volcán Masaya', '2025-04-04', 700, false],
            ['Feria gastronómica', '2025-07-25', 200, true],
            ['Desfile patrio', '2025-09-14', 480, true],
        ]],
        2026 => ['2026-01-28', '2026-11-25', 920, 500, 1500, 2300, [
            ['Excursión a Granada', '2026-03-27', 750, false],
            ['Feria científica', '2026-08-14', 180, true],
            ['Desfile patrio', '2026-09-14', 500, true],
        ]],
    ];

    private const NOMBRES_F = ['María José', 'Ana Sofía', 'Valeria', 'Camila', 'Daniela', 'Fernanda', 'Isabella', 'Gabriela', 'Andrea', 'Paola', 'Ximena', 'Mariana', 'Lucía', 'Sara', 'Allison', 'Nicole', 'Abigail', 'Danna', 'Melissa', 'Karla', 'Alejandra', 'Fátima', 'Rebeca', 'Ashley', 'Sofía', 'Valentina', 'Kimberly', 'Raquel'];

    private const NOMBRES_M = ['José Luis', 'Carlos', 'Juan Pablo', 'Luis Ángel', 'Diego', 'Kevin', 'Josué', 'Mateo', 'Santiago', 'Gabriel', 'Ángel David', 'Bryan', 'Jorge', 'Óscar', 'Daniel', 'Samuel', 'Emmanuel', 'Isaac', 'Fernando', 'Andrés', 'Eduardo', 'Moisés', 'Joel', 'Ricardo', 'Elías', 'Axel', 'Christopher', 'Marcos'];

    private const APELLIDOS = ['López', 'García', 'Martínez', 'Hernández', 'González', 'Pérez', 'Rodríguez', 'Sánchez', 'Ramírez', 'Cruz', 'Flores', 'Gómez', 'Morales', 'Reyes', 'Jarquín', 'Castillo', 'Ortiz', 'Mendoza', 'Rivera', 'Chávez', 'Torres', 'Vargas', 'Rocha', 'Obando', 'Membreño', 'Gutiérrez', 'Aguilar', 'Zeledón', 'Blandón', 'Úbeda', 'Somarriba', 'Lacayo', 'Espinal', 'Duarte', 'Solórzano', 'Téllez'];

    private const PARENTESCOS = ['madre', 'madre', 'madre', 'padre', 'padre', 'abuela', 'tía'];

    /** @var array<int, int> docente => usuario */
    private array $usuarioDe = [];

    private int $cajera;

    private int $codigo;

    private int $telefono = 0;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoSeeder no corre en producción.');

            return;
        }
        if (Docente::where('documento', self::MARCA)->exists() || PeriodoLectivo::whereIn('nombre', ['2024', '2025'])->exists()) {
            $this->command->warn('Los datos de demostración ya están cargados (o ya existen los años 2024/2025): no se hace nada.');

            return;
        }
        if (! PeriodoLectivo::where('nombre', '2026')->exists() || ! DB::table('grados')->exists() || ! DB::table('grado_materias')->exists()) {
            $this->command->error('Faltan el año 2026, los grados o el plan de materias: cárgalos primero (o usa CatalogoDemoSeeder).');

            return;
        }

        // Todo o nada: si algo falla a la mitad no quedan datos parciales (y se puede volver a correr).
        $clave = Str::password(12, symbols: false);
        DB::transaction(fn () => $this->cargar($clave));

        // Tras una carga tan grande MySQL queda con estadísticas viejas y no usa los índices (Estado de cuenta tardaba 47 s).
        DB::select('ANALYZE TABLE alumnos, alumno_encargados, matriculas, evaluaciones, calificaciones, asistencias_corte, cargos, pagos, pago_detalles');

        $this->command->newLine();
        $this->command->info('Datos de demostración cargados.');
        $this->command->warn("Cuentas (clave temporal para todas, se cambia al entrar): docente01@ejemplo.test … docente12@ejemplo.test y caja@ejemplo.test — {$clave}");
    }

    private function cargar(string $clave): void
    {
        mt_srand(2026); // siempre los mismos datos
        $this->codigo = (int) DB::table('alumnos')->where('codigo', 'like', 'AL%')->max(DB::raw('CAST(SUBSTRING(codigo, 3) AS UNSIGNED)'));

        $docentes = $this->personal($clave);
        $grados = DB::table('grados')->orderBy('orden')->get(['id', 'orden', 'nombre']);
        $plan = DB::table('grado_materias as gm')->join('materias as m', 'm.id', '=', 'gm.materia_id')
            ->orderBy('m.orden_boletin')->get(['gm.grado_id', 'm.id', 'm.nombre'])->groupBy('grado_id');

        $conceptos = [
            'matricula' => ConceptoCobro::where('tipo', TipoConcepto::Matricula)->where('activo', true)->first(),
            'papeleria' => ConceptoCobro::where('tipo', TipoConcepto::Papeleria)->where('activo', true)->first(),
            'mensualidad' => ConceptoCobro::where('tipo', TipoConcepto::Mensualidad)->where('activo', true)->first(),
        ];
        foreach (['matricula' => 'Matrícula', 'papeleria' => 'Papelería', 'mensualidad' => 'Mensualidad'] as $tipo => $nombre) {
            $conceptos[$tipo] ??= ConceptoCobro::create(['nombre' => $nombre, 'tipo' => TipoConcepto::from($tipo), 'activo' => true]);
        }

        $alumnosPrevios = []; // grado orden => [alumno_id…] del año anterior
        $familias = [];        // encargados creados, para hermanos
        $recibos = [];

        foreach (self::ANIOS as $anio => [$inicio, $fin, $mensual, $papel, $matric, $libros, $actividades]) {
            $this->command->info("Año {$anio}…");
            $periodo = $this->periodo($anio, $inicio, $fin);
            $secciones = $this->secciones($periodo, $grados);
            $this->asignaciones($periodo, $secciones, $grados, $plan, $docentes);

            // Matrículas: los del año anterior pasan de grado; Noveno egresa; se completa con nuevos.
            $existentes = DB::table('matriculas')->where('periodo_id', $periodo->id)->pluck('id')->all();
            $nuevas = [];
            $actuales = [];
            foreach ($grados as $g) {
                $sec = $secciones[$g->id];
                $ya = DB::table('matriculas')->where('seccion_id', $sec)->count();
                $meta = mt_rand(12, 15);
                $vienen = $alumnosPrevios[$g->orden - 1] ?? [];
                // 1 de cada 15, más o menos, no sigue en el colegio.
                $vienen = array_values(array_filter($vienen, fn () => mt_rand(1, 15) > 1));
                $lista = array_slice($vienen, 0, max(0, $meta - $ya));
                while (count($lista) + $ya < $meta) {
                    $lista[] = $this->alumno($anio, $g->orden, $familias);
                }
                foreach ($lista as $alumnoId) {
                    $continua = in_array($alumnoId, $vienen, true);
                    $nuevas[] = Matricula::create([
                        'alumno_id' => $alumnoId,
                        'seccion_id' => $sec,
                        'periodo_id' => $periodo->id,
                        'fecha_matricula' => Carbon::parse($inicio)->subDays(mt_rand(3, 25))->toDateString(),
                        'tipo' => $continua ? 'continuidad' : ($g->orden === 1 ? 'nuevo' : (mt_rand(0, 1) ? 'nuevo' : 'traslado')),
                        'estado' => EstadoMatricula::Activa,
                    ]);
                }
                $actuales[$g->orden] = array_merge(
                    DB::table('matriculas')->where('seccion_id', $sec)->whereIn('id', $existentes ?: [0])->pluck('alumno_id')->all(),
                    $lista,
                );
            }
            $alumnosPrevios = $actuales;
            $ids = array_map(fn ($m) => $m->id, $nuevas);

            // Precios del año y cargos.
            $catalogo = app(CatalogoCobros::class);
            foreach (['matricula' => $matric, 'papeleria' => $papel, 'mensualidad' => $mensual] as $tipo => $monto) {
                $c = $conceptos[$tipo];
                $faltan = DB::table('grados')->count() - DB::table('tarifas')->where('periodo_id', $periodo->id)->where('concepto_id', $c->id)->count();
                if ($faltan > 0) {
                    $catalogo->guardar(['tipo' => $c->tipo, 'nombre' => $c->nombre, 'modo' => 'todos', 'monto' => $monto, 'montos' => []], $periodo, $c);
                }
            }
            $generador = app(GeneradorCargos::class);
            foreach ($nuevas as $m) {
                $generador->paraMatricula($m, Carbon::parse($m->fecha_matricula));
            }

            $libro = $this->cobro($catalogo, $periodo, TipoConcepto::Otro, 'Libros de texto', $inicio, $libros);
            $generador->paraActividad($libro, $ids, Carbon::parse($inicio)->subDays(30));
            foreach ($actividades as [$nombre, $fecha, $monto, $todos]) {
                $act = $this->cobro($catalogo, $periodo, TipoConcepto::Actividad, $nombre, $fecha, $monto, $todos);
                $van = $todos ? $ids : array_values(array_filter($ids, fn () => mt_rand(1, 100) <= 75));
                $generador->paraActividad($act, $van, Carbon::parse($fecha)->subDays(21));
            }

            $this->notas($periodo, $secciones, $ids);
            $recibos = array_merge($recibos, $this->recibosDelAnio($ids, $inicio));

            if ($anio < 2026) {
                DB::table('matriculas')->whereIn('id', $ids)->update(['estado' => EstadoMatricula::Finalizada->value]);
            }
        }

        $this->command->info('Recibos…');
        $this->registrarRecibos($recibos);

        $this->command->info('Matrícula 2027 anticipada…');
        $anticipada = app(MatriculaAnticipada::class);
        $ultimo = PeriodoLectivo::where('nombre', '2026')->sole();
        if (! MatriculaAnticipada::haySiguiente($ultimo) && ! $anticipada->de($ultimo)) {
            $anticipada->guardar($ultimo, number_format(self::MATRICULA_2027, 2, '.', ''));
        }
    }

    /** 12 docentes con cuenta y 1 cajera. @return list<int> ids de docentes (1–9 aula, 10–12 secundaria) */
    private function personal(string $clave): array
    {
        $especialidad = ['Educación inicial', 'Educación inicial', 'Educación inicial', 'Educación primaria', 'Educación primaria', 'Educación primaria',
            'Educación primaria', 'Educación primaria', 'Educación primaria', 'Ciencias físico-naturales y Matemática', 'Lengua, Literatura e Inglés', 'Ciencias Sociales'];
        $hash = Hash::make($clave);
        $ids = [];
        foreach (range(1, 12) as $i) {
            $mujer = $i <= 8 || $i === 11;
            $nombre = $this->elegir($mujer ? self::NOMBRES_F : self::NOMBRES_M);
            $apellidos = $this->elegir(self::APELLIDOS).' '.$this->elegir(self::APELLIDOS);
            $d = Docente::create([
                'documento' => sprintf('DEMO-D%02d', $i),
                'nombres' => $nombre,
                'apellidos' => $apellidos,
                'sexo' => $mujer ? 'femenino' : 'masculino',
                'telefono' => $this->telefono(),
                'correo' => sprintf('docente%02d@ejemplo.test', $i),
                'especialidad' => $especialidad[$i - 1],
                'fecha_ingreso' => Carbon::create(2018 + ($i % 6), 1, 15)->toDateString(),
                'activo' => true,
            ]);
            $u = Usuario::create(['correo' => $d->correo, 'nombre' => "{$nombre} {$apellidos}", 'contrasena_hash' => $hash, 'activo' => true, 'debe_cambiar_contrasena' => true]);
            $u->forceFill(['docente_id' => $d->id])->save();
            $u->sincronizarRoles([Rol::Docente]);
            $this->usuarioDe[$d->id] = $u->id;
            $ids[] = $d->id;
        }

        $caja = Usuario::create(['correo' => 'caja@ejemplo.test', 'nombre' => $this->elegir(self::NOMBRES_F).' '.$this->elegir(self::APELLIDOS), 'contrasena_hash' => $hash, 'activo' => true, 'debe_cambiar_contrasena' => true]);
        $caja->sincronizarRoles([Rol::Caja]);
        $this->cajera = $caja->id;

        return $ids;
    }

    private function periodo(int $anio, string $inicio, string $fin): PeriodoLectivo
    {
        $periodo = PeriodoLectivo::firstOrCreate(['nombre' => (string) $anio], ['fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'nota_minima' => 60]);
        if (DB::table('semestres')->where('periodo_id', $periodo->id)->exists()) {
            return $periodo; // 2026 ya tiene su calendario
        }

        $a = Carbon::parse($inicio);
        $f = Carbon::parse($fin);
        $mitad = $a->copy()->addDays(intdiv($a->diffInDays($f), 2));
        $cortes = [
            [1, $a, $a->copy()->addDays(intdiv($a->diffInDays($mitad), 2))],
            [2, null, $mitad],
            [3, null, $mitad->copy()->addDays(1 + intdiv($mitad->diffInDays($f), 2))],
            [4, null, $f],
        ];
        foreach ([1 => [$a, $mitad], 2 => [$mitad->copy()->addDay(), $f]] as $n => [$si, $sf]) {
            $semestre = DB::table('semestres')->insertGetId(['periodo_id' => $periodo->id, 'numero' => $n, 'fecha_inicio' => $si->toDateString(), 'fecha_fin' => $sf->toDateString()]);
            foreach ($n === 1 ? [0, 1] : [2, 3] as $k) {
                $desde = $k === 0 ? $a : $cortes[$k - 1][2]->copy()->addDay();
                DB::table('cortes')->insert(['semestre_id' => $semestre, 'numero' => $k + 1, 'fecha_inicio' => $desde->toDateString(), 'fecha_fin' => $cortes[$k][2]->toDateString(), 'cerrado' => true]);
            }
        }
        DB::table('componentes_nota')->insert([
            ['periodo_id' => $periodo->id, 'nombre' => 'Acumulativo', 'porcentaje' => 70],
            ['periodo_id' => $periodo->id, 'nombre' => 'Examen', 'porcentaje' => 30],
        ]);

        return $periodo;
    }

    /** Sección A de cada grado (2026 ya las tiene). @return array<int, int> grado_id => seccion_id */
    private function secciones(PeriodoLectivo $periodo, $grados): array
    {
        $r = [];
        foreach ($grados as $g) {
            $id = DB::table('secciones')->where('periodo_id', $periodo->id)->where('grado_id', $g->id)->orderBy('nombre')->value('id');
            $r[$g->id] = $id ?? DB::table('secciones')->insertGetId(['grado_id' => $g->id, 'periodo_id' => $periodo->id, 'nombre' => 'A', 'cupo_maximo' => 30]);
        }

        return $r;
    }

    /**
     * Inicial y Primaria: el maestro de aula da casi todo (Inglés, Educación Física y Computación las dan
     * los de secundaria). Secundaria: las materias se reparten entre los 3. No pisa asignaciones existentes.
     */
    private function asignaciones(PeriodoLectivo $periodo, array $secciones, $grados, $plan, array $docentes): void
    {
        $inicio = Carbon::parse($periodo->fecha_inicio)->toDateString();
        foreach ($grados as $g) {
            $sec = $secciones[$g->id];
            $aula = $g->orden <= 9 ? $docentes[$g->orden - 1] : $docentes[9 + ($g->orden - 10)];
            foreach ($plan->get($g->id, collect())->values() as $i => $m) {
                $docente = match (true) {
                    $g->orden >= 10 => $docentes[9 + ($i % 3)],
                    str_starts_with($m->nombre, 'Ingl') => $docentes[10],
                    str_starts_with($m->nombre, 'Educaci') => $docentes[9],
                    str_starts_with($m->nombre, 'Computaci') => $docentes[11],
                    default => $aula,
                };
                $hay = DB::table('asignaciones')->where('seccion_id', $sec)->where('materia_id', $m->id)->whereNull('fecha_fin')->exists();
                if (! $hay) {
                    DB::table('asignaciones')->insert(['seccion_id' => $sec, 'materia_id' => $m->id, 'docente_id' => $docente, 'fecha_inicio' => $inicio]);
                }
            }
            if (! DB::table('seccion_guias')->where('seccion_id', $sec)->whereNull('fecha_fin')->exists()) {
                DB::table('seccion_guias')->insert(['seccion_id' => $sec, 'docente_id' => $aula, 'fecha_inicio' => $inicio]);
            }
        }
    }

    /** Alumno nuevo, de la edad del grado; a veces es hermano de otro (mismo encargado). */
    private function alumno(int $anio, int $orden, array &$familias): int
    {
        $mujer = mt_rand(0, 1) === 1;
        $hermano = $familias && mt_rand(1, 100) <= 22;
        $familia = $hermano ? $familias[array_rand($familias)] : null;
        $apellidos = $familia['apellidos'] ?? $this->elegir(self::APELLIDOS).' '.$this->elegir(self::APELLIDOS);
        $nacio = Carbon::create($anio - (2 + $orden), mt_rand(1, 12), mt_rand(1, 28));

        $alumnoId = DB::table('alumnos')->insertGetId([
            'codigo' => 'AL'.str_pad((string) ++$this->codigo, 7, '0', STR_PAD_LEFT),
            'nombres' => $this->elegir($mujer ? self::NOMBRES_F : self::NOMBRES_M),
            'apellidos' => $apellidos,
            'fecha_nacimiento' => $nacio->toDateString(),
            'sexo' => $mujer ? 'femenino' : 'masculino',
            'direccion' => 'Barrio '.$this->elegir(['San Judas', 'Altagracia', 'Monseñor Lezcano', 'Las Brisas', 'Villa Fontana', 'Bello Horizonte', 'Linda Vista']).', casa '.mt_rand(1, 300),
            'activo' => true,
            'creado_en' => Carbon::create($anio, 1, 5),
        ]);

        if (! $familia) {
            $parentesco = $this->elegir(self::PARENTESCOS);
            $mujerE = in_array($parentesco, ['madre', 'abuela', 'tía'], true);
            $partes = explode(' ', $apellidos);
            $familia = [
                'apellidos' => $apellidos,
                'parentesco' => $parentesco,
                'id' => DB::table('encargados')->insertGetId([
                    'nombres' => $this->elegir($mujerE ? self::NOMBRES_F : self::NOMBRES_M),
                    'apellidos' => $parentesco === 'padre' ? $apellidos : $partes[mt_rand(0, 1)].' '.$this->elegir(self::APELLIDOS),
                    'telefono' => $this->telefono(),
                    'correo' => null,
                ]),
            ];
            $familias[] = $familia;
        }
        DB::table('alumno_encargados')->insert(['alumno_id' => $alumnoId, 'encargado_id' => $familia['id'], 'parentesco' => $familia['parentesco'], 'es_principal' => true, 'acceso_en_linea' => true]);

        return $alumnoId;
    }

    /** Actividad u otro cobro del año, con el mismo precio para todos (o un poco más en secundaria). */
    private function cobro(CatalogoCobros $catalogo, PeriodoLectivo $periodo, TipoConcepto $tipo, string $nombre, string $fecha, float $monto, bool $obligatoria = false): Actividad
    {
        $secundaria = in_array($nombre, ['Excursión a Granada', 'Paseo a la playa', 'Paseo al volcán Masaya'], true);
        $montos = [];
        if ($secundaria) {
            foreach (DB::table('grados')->get(['id', 'orden']) as $g) {
                $montos[$g->id] = $g->orden >= 10 ? $monto + 100 : $monto;
            }
        }
        $catalogo->guardar(['tipo' => $tipo, 'nombre' => $nombre, 'fecha' => $fecha, 'obligatoria' => $obligatoria, 'modo' => $secundaria ? 'grado' : 'todos', 'monto' => $monto, 'montos' => $montos], $periodo);

        return Actividad::where('periodo_id', $periodo->id)->where('nombre', $nombre)->firstOrFail();
    }

    /**
     * Notas de los 4 cortes de las matrículas nuevas: por clase y corte, dos acumulativos de 35 pts y un
     * examen de 30 (si la clase ya tiene evaluaciones, se usan esas). Cada alumno tiene su nivel, con
     * variación por materia y corte. Más asistencia por corte. Inserciones por lotes.
     */
    private function notas(PeriodoLectivo $periodo, array $secciones, array $matriculaIds): void
    {
        if (! $matriculaIds) {
            return;
        }
        $cortes = DB::table('cortes as c')->join('semestres as s', 's.id', '=', 'c.semestre_id')->where('s.periodo_id', $periodo->id)
            ->orderBy('c.numero')->get(['c.id', 'c.numero', 'c.fecha_inicio', 'c.fecha_fin']);
        $comp = DB::table('componentes_nota')->where('periodo_id', $periodo->id)->pluck('id', 'nombre');
        $topes = DB::table('componentes_nota')->where('periodo_id', $periodo->id)->pluck('porcentaje', 'id')->map(fn ($v) => (float) $v);
        $mats = DB::table('matriculas')->whereIn('id', $matriculaIds)->get(['id', 'seccion_id'])->groupBy('seccion_id');
        $nivel = [];
        foreach ($matriculaIds as $id) {
            $nivel[$id] = min(98, max(58, $this->normal(82, 9)));
        }

        foreach ($secciones as $sec) {
            $deSeccion = $mats->get($sec, collect())->pluck('id')->all();
            if (! $deSeccion) {
                continue;
            }
            $asig = DB::table('asignaciones')->where('seccion_id', $sec)->whereNull('fecha_fin')->pluck('docente_id', 'materia_id');
            $filas = [];
            foreach ($asig as $materiaId => $docenteId) {
                $quien = $this->usuarioDe[$docenteId] ?? DB::table('usuarios')->where('docente_id', $docenteId)->value('id') ?? $this->cajera;
                $ajuste = $this->normal(0, 5);
                foreach ($cortes as $c) {
                    $evals = DB::table('evaluaciones')->where('seccion_id', $sec)->where('materia_id', $materiaId)->where('corte_id', $c->id)->get(['id', 'componente_id', 'puntaje_maximo']);
                    if ($evals->isEmpty()) {
                        $dia = fn (int $d) => Carbon::parse($c->fecha_inicio)->addDays($d)->min(Carbon::parse($c->fecha_fin))->toDateString();
                        foreach ([['Tareas y trabajos', 'Acumulativo', 35, 20], ['Trabajo en clase', 'Acumulativo', 35, 40], ['Examen del corte', 'Examen', 30, 70]] as [$n, $k, $pts, $d]) {
                            DB::table('evaluaciones')->insert(['seccion_id' => $sec, 'materia_id' => $materiaId, 'corte_id' => $c->id, 'componente_id' => $comp[$k], 'nombre' => $n, 'fecha' => $dia($d), 'puntaje_maximo' => $pts, 'creado_por' => $quien]);
                        }
                        $evals = DB::table('evaluaciones')->where('seccion_id', $sec)->where('materia_id', $materiaId)->where('corte_id', $c->id)->get(['id', 'componente_id', 'puntaje_maximo']);
                    }
                    // Si lo que valen pasa del tope del componente, se reparte en proporción.
                    $suma = $evals->groupBy('componente_id')->map(fn ($e) => $e->sum(fn ($x) => (float) $x->puntaje_maximo));
                    foreach ($deSeccion as $mid) {
                        $base = $nivel[$mid] + $ajuste + $this->normal(0, 5);
                        foreach ($evals as $e) {
                            $factor = min(1, ($topes[$e->componente_id] ?? 100) / max(1, $suma[$e->componente_id]));
                            $pct = min(1, max(0.35, ($base + $this->normal(0, 4)) / 100));
                            $filas[] = ['evaluacion_id' => $e->id, 'matricula_id' => $mid, 'puntos' => round($pct * (float) $e->puntaje_maximo * $factor * 2) / 2, 'registrado_por' => $quien, 'registrado_en' => Carbon::parse($c->fecha_fin)->subDays(2)];
                        }
                    }
                }
            }
            foreach (array_chunk($filas, 2000) as $lote) {
                DB::table('calificaciones')->insertOrIgnore($lote);
            }

            $guia = DB::table('seccion_guias')->where('seccion_id', $sec)->whereNull('fecha_fin')->value('docente_id');
            $quien = $this->usuarioDe[$guia] ?? $this->cajera;
            $asis = [];
            foreach ($deSeccion as $mid) {
                foreach ($cortes as $c) {
                    $faltas = max(0, (int) round($this->normal(1.5, 1.5)));
                    $asis[] = ['matricula_id' => $mid, 'corte_id' => $c->id, 'porcentaje_asistencia' => max(80, 100 - $faltas * 2.5), 'porcentaje_puntualidad' => max(75, min(100, round($this->normal(95, 4)))), 'inasistencias' => $faltas, 'registrado_por' => $quien];
                }
            }
            DB::table('asistencias_corte')->insertOrIgnore($asis);
        }
    }

    /**
     * Recibos del año (todo pagado): matrícula, papelería y libros al matricular; cada mensualidad entre
     * el 1 y el 10 de su mes; cada actividad unos días antes. @return list<array{fecha:string, encargado:?int, cargos:array<int,string>}>
     */
    private function recibosDelAnio(array $matriculaIds, string $inicio): array
    {
        $hoy = Carbon::today();
        $cargos = DB::table('cargos as c')->join('conceptos_cobro as co', 'co.id', '=', 'c.concepto_id')
            ->join('matriculas as m', 'm.id', '=', 'c.matricula_id')
            ->leftJoin('actividades as a', 'a.id', '=', 'c.actividad_id')
            ->whereIn('c.matricula_id', $matriculaIds ?: [0])->where('c.anulado', 0)
            ->get(['c.id', 'c.matricula_id', 'c.monto', 'c.descuento', 'c.mes', 'c.fecha_vencimiento', 'co.tipo', 'm.alumno_id', 'm.fecha_matricula', 'a.fecha as fecha_actividad']);
        $encargado = DB::table('alumno_encargados')->whereIn('alumno_id', $cargos->pluck('alumno_id')->unique()->all() ?: [0])
            ->where('es_principal', 1)->pluck('encargado_id', 'alumno_id');

        $recibos = [];
        foreach ($cargos->groupBy('matricula_id') as $deUno) {
            $al = $deUno->first();
            $grupos = [];
            foreach ($deUno as $c) {
                $monto = number_format((float) $c->monto - (float) $c->descuento, 2, '.', '');
                if (in_array($c->tipo, ['matricula', 'papeleria'], true) || ($c->tipo === 'otro' && $c->fecha_actividad === $inicio)) {
                    $fecha = Carbon::parse($c->fecha_matricula);
                } elseif ($c->mes) {
                    $fecha = Carbon::parse($c->mes)->addDays(mt_rand(0, 9));
                } else {
                    $fecha = Carbon::parse($c->fecha_actividad ?? $c->fecha_vencimiento)->subDays(mt_rand(2, 12));
                }
                $fecha = $fecha->min($hoy)->toDateString();
                $grupos[$fecha][$c->id] = $monto;
            }
            foreach ($grupos as $fecha => $aplicar) {
                $recibos[] = ['fecha' => $fecha, 'encargado' => $encargado[$al->alumno_id] ?? null, 'cargos' => $aplicar];
            }
        }

        return $recibos;
    }

    /** Inserta los recibos en orden de fecha, con número correlativo después del último que exista. */
    private function registrarRecibos(array $recibos): void
    {
        usort($recibos, fn ($a, $b) => [$a['fecha'], $a['encargado']] <=> [$b['fecha'], $b['encargado']]);
        $prefijo = (string) config('cobros.recibo_prefijo', 'R-');
        $digitos = (int) config('cobros.recibo_digitos', 6);
        $n = (int) DB::table('pagos')->where('numero_recibo', 'like', $prefijo.'%')->max(DB::raw('CAST(SUBSTRING(numero_recibo, '.(strlen($prefijo) + 1).') AS UNSIGNED)'));

        foreach (array_chunk($recibos, 500) as $lote) {
            DB::transaction(function () use ($lote, $prefijo, $digitos, &$n) {
                foreach ($lote as $r) {
                    $transferencia = mt_rand(1, 100) <= 20;
                    $id = DB::table('pagos')->insertGetId([
                        'numero_recibo' => $prefijo.str_pad((string) ++$n, $digitos, '0', STR_PAD_LEFT),
                        'encargado_id' => $r['encargado'],
                        'fecha_pago' => $r['fecha'],
                        'metodo' => $transferencia ? 'transferencia' : 'efectivo',
                        'referencia' => $transferencia ? (string) mt_rand(10000000, 99999999) : null,
                        'registrado_por' => $this->cajera,
                        'anulado' => false,
                    ]);
                    DB::table('pago_detalles')->insert(array_map(fn ($cargo, $monto) => ['pago_id' => $id, 'cargo_id' => $cargo, 'monto_aplicado' => $monto], array_keys($r['cargos']), $r['cargos']));
                }
            });
        }
    }

    private function elegir(array $lista): string
    {
        return $lista[mt_rand(0, count($lista) - 1)];
    }

    /** Teléfono claramente ficticio: 0000-0001, 0000-0002… */
    private function telefono(): string
    {
        return '0000-'.str_pad((string) ++$this->telefono, 4, '0', STR_PAD_LEFT);
    }

    private function normal(float $media, float $desv): float
    {
        $u = max(1e-9, mt_rand() / mt_getrandmax());
        $v = mt_rand() / mt_getrandmax();

        return $media + $desv * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }
}
