<?php

namespace Database\Seeders;

use App\Models\Escala;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\PeriodoLectivo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de EJEMPLO que DemoSeeder necesita en una base recién instalada. Correrlo antes:
 *
 *   php artisan db:seed --class=CatalogoDemoSeeder
 *   php artisan db:seed --class=DemoSeeder
 *
 *  - Año 2026 (su calendario, sus componentes y sus secciones los crea DemoSeeder).
 *  - 12 grados con orden 1–12: 3 de Inicial, 6 de Primaria y 3 de Secundaria (DemoSeeder reparte así a los docentes).
 *  - Las dos escalas del colegio (config academico.escalas_colegio) y las 13 clases del boletín de ejemplo.
 *
 * Los grados y el plan de cada uno son inventados: los reales están pendientes (docs/pendientes.md).
 * Solo corre si no hay años, grados, materias ni escalas. Nunca en producción.
 */
class CatalogoDemoSeeder extends Seeder
{
    private const GRADOS = [
        1 => 'Primer Nivel', 'Segundo Nivel', 'Tercer Nivel',
        'Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto', 'Sexto',
        'Séptimo', 'Octavo', 'Noveno',
    ];

    /** Clases en el orden del boletín: [código, nombre, desde qué grado (orden) se lleva]. */
    private const MATERIAS = [
        ['CEV', 'Creciendo en Valores', 1],
        ['DDM', 'Derecho y Dignidad de la Mujer', 4],
        ['EFI', 'Educación Física', 1],
        ['AEP', 'AEP', 4],
        ['GEO', 'Geografía', 7],
        ['LYL', 'Lengua y Literatura', 1],
        ['ING', 'Inglés', 1],
        ['TAC', 'Taller de arte y cultura', 1],
        ['CNA', 'Ciencias Naturales', 4],
        ['MAT', 'Matemática', 1],
        ['BIB', 'Biblia', 1],
        ['COM', 'Computación', 4],
        ['DPC', 'Desempeño Personal y Ciudadano', 1],
    ];

    private const DESEMPENO = 'Desempeño Personal y Ciudadano';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('CatalogoDemoSeeder no corre en producción.');

            return;
        }
        foreach (['periodos_lectivos', 'grados', 'materias', 'escalas'] as $tabla) {
            if (DB::table($tabla)->exists()) {
                $this->command->warn("Ya hay datos en {$tabla}: no se hace nada.");

                return;
            }
        }

        DB::transaction(function () {
            PeriodoLectivo::create(['nombre' => '2026', 'fecha_inicio' => '2026-01-28', 'fecha_fin' => '2026-11-25', 'nota_minima' => 60]);

            $escalas = [];
            foreach (config('academico.escalas_colegio') as $nombre => $niveles) {
                $escala = Escala::create(['nombre' => $nombre]);
                $escala->niveles()->createMany($niveles);
                $escalas[$nombre] = $escala->id;
            }

            $grados = [];
            foreach (self::GRADOS as $orden => $nombre) {
                $grados[$orden] = Grado::create(['nombre' => $nombre, 'orden' => $orden])->id;
            }

            foreach (self::MATERIAS as $i => [$codigo, $nombre, $desde]) {
                Materia::create([
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'escala_id' => $escalas[$nombre === self::DESEMPENO ? self::DESEMPENO : 'Escala de Calificaciones'],
                    'orden_boletin' => $i + 1,
                ])->grados()->attach(array_filter($grados, fn (int $orden) => $orden >= $desde, ARRAY_FILTER_USE_KEY));
            }
        });

        $this->command->info('Catálogo de ejemplo creado: año 2026, 12 grados, 13 clases y 2 escalas.');
    }
}
