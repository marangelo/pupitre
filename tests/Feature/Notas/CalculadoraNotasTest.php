<?php

namespace Tests\Feature\Notas;

use App\Models\Calificacion;
use App\Models\Corte;
use App\Models\Materia;
use App\Models\Matricula;
use App\Servicios\Notas\CalculadoraNotas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalculadoraNotasTest extends TestCase
{
    use ArmaAnioEscolar;
    use DatabaseTransactions;

    /** Caso de prueba de docs/reglas-de-negocio.md (notas inventadas): clase, C1..C4, Sem I, Sem II, Final, Nivel. */
    private const BOLETIN_EJEMPLO = [
        ['Creciendo en Valores', 91, 86, 89, 95, 90, 93, 91, 'AA'],
        ['Derecho y Dignidad de la Mujer', 78, 83, 81, 88, 85, 87, 84, 'AS'],
        ['Educación Física', 97, 100, 99, 94, 99, 97, 98, 'AA'],
        ['AEP', 85, 85, 85, 90, 90, 90, 88, 'AS'],
        ['Geografía', 71, 76, 74, 80, 79, 80, 77, 'AS'],
        ['Lengua y Literatura', 88, 79, 84, 84, 81, 83, 83, 'AS'],
        ['Inglés', 64, 70, 67, 73, 68, 71, 69, 'AE'],
        ['Taller de arte y cultura', 100, 95, 98, 98, 100, 99, 98, 'AA'],
        ['Ciencias Naturales', 75, 62, 69, 81, 77, 79, 74, 'AE'],
        ['Matemática', 83, 90, 87, 86, 95, 91, 89, 'AS'],
        ['Biblia', 92, 89, 91, 87, 93, 90, 90, 'AA'],
        ['Computación', 99, 96, 98, 100, 97, 99, 98, 'AA'],
        ['Desempeño Per. y Ciudadano', 87, 90, 89, 92, 91, 92, 90, 'AA'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->armarAnio();
    }

    /**
     * Pone la nota de corte $nota a la matrícula: un acumulativo de 70 puntos y un examen de 30, con los
     * puntos repartidos en la misma proporción, así la suma da exactamente $nota.
     */
    private function notaDeCorte(Materia $materia, int $corte, Matricula $matricula, float $nota): void
    {
        foreach ([$this->acumulativo, $this->examen] as $componente) {
            $e = $this->evaluacion($materia, $corte, $componente, ['nombre' => $componente->nombre]);
            Calificacion::factory()->create(['evaluacion_id' => $e->id, 'matricula_id' => $matricula->id, 'puntos' => round($nota * (float) $componente->porcentaje / 100, 2), 'registrado_por' => $e->creado_por]);
        }
    }

    public function test_reproduce_exactamente_el_boletin_de_ejemplo(): void
    {
        $matricula = $this->matricula();
        foreach (self::BOLETIN_EJEMPLO as $i => [$nombre, $c1, $c2, , $c3, $c4]) {
            $escala = str_starts_with($nombre, 'Desempeño') ? $this->escalaDesempeno : $this->escalaClases;
            $materia = $this->materia($nombre, $i + 1, $escala);
            foreach ([1 => $c1, 2 => $c2, 3 => $c3, 4 => $c4] as $corte => $nota) {
                $this->notaDeCorte($materia, $corte, $matricula, $nota);
            }
        }

        DB::enableQueryLog();
        $boletin = app(CalculadoraNotas::class)->boletinDeMatricula(Matricula::findOrFail($matricula->id));
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()), 'El boletín se arma con pocas consultas.');

        $this->assertCount(13, $boletin->filas);
        foreach (self::BOLETIN_EJEMPLO as $i => [$nombre, $c1, $c2, $s1, $c3, $c4, $s2, $final, $nivel]) {
            $fila = $boletin->filas[$i];
            $this->assertSame($nombre, $fila->materia);
            $this->assertSame(
                [$c1, $c2, $s1, $c3, $c4, $s2, $final, $nivel],
                [$fila->corteRedondeado(1), $fila->corteRedondeado(2), $fila->semestreRedondeado(1), $fila->corteRedondeado(3), $fila->corteRedondeado(4), $fila->semestreRedondeado(2), $fila->finalRedondeado(), $fila->nivel()['codigo']],
                "Fila {$nombre}",
            );
        }
        $this->assertSame([], $boletin->reprobadas());
    }

    public function test_el_final_se_redondea_solo_al_final(): void
    {
        $matricula = $this->matricula();
        $materia = $this->materia('Matemática', 1);
        // Sem I = 84.5 (→85) y Sem II = 84.4 (→84). Promediar los semestres redondeados daría 84.5 → 85;
        // lo correcto es promediar los 4 cortes: 84.45 → 84.
        foreach ([1 => 84.5, 2 => 84.5, 3 => 84.4, 4 => 84.4] as $corte => $nota) {
            $this->notaDeCorte($materia, $corte, $matricula, $nota);
        }

        $fila = app(CalculadoraNotas::class)->boletinDeMatricula($matricula)->filas[0];

        $this->assertSame(85, $fila->semestreRedondeado(1));
        $this->assertSame(84, $fila->semestreRedondeado(2));
        $this->assertEqualsWithDelta(84.45, $fila->final(), 1e-9);
        $this->assertSame(84, $fila->finalRedondeado());
        $this->assertSame('AS', $fila->nivel()['codigo']);
    }

    public function test_medio_punto_sube_y_59_es_ai(): void
    {
        $this->assertSame(90, CalculadoraNotas::redondear(89.5));
        $this->assertSame(89, CalculadoraNotas::redondear(89.4999));
        $this->assertSame(60, CalculadoraNotas::redondear(59.5));

        $matricula = $this->matricula();
        $materia = $this->materia('Inglés', 1);
        foreach ([1 => 59, 2 => 59, 3 => 59, 4 => 59] as $corte => $nota) {
            $this->notaDeCorte($materia, $corte, $matricula, $nota);
        }
        $boletin = app(CalculadoraNotas::class)->boletinDeMatricula($matricula);

        $this->assertSame('AI', $boletin->filas[0]->nivel()['codigo']);
        $this->assertCount(1, $boletin->reprobadas());
    }

    public function test_evaluacion_sin_calificar_cuenta_cero_y_suma_por_componente(): void
    {
        $matricula = $this->matricula();
        $materia = $this->materia('Biblia', 1);
        // Acumulativo: 2 tareas de 35 puntos, solo una calificada (30) → lleva 30 de 70 (no se escala).
        $t1 = $this->evaluacion($materia, 1, $this->acumulativo, ['nombre' => 'Tarea 1', 'puntaje_maximo' => 35]);
        $this->evaluacion($materia, 1, $this->acumulativo, ['nombre' => 'Tarea 2', 'puntaje_maximo' => 35]);
        // Examen de 30 puntos con 22.5.
        $ex = $this->evaluacion($materia, 1, $this->examen, ['nombre' => 'Examen', 'puntaje_maximo' => 30]);
        Calificacion::factory()->create(['evaluacion_id' => $t1->id, 'matricula_id' => $matricula->id, 'puntos' => 30]);
        Calificacion::factory()->create(['evaluacion_id' => $ex->id, 'matricula_id' => $matricula->id, 'puntos' => 22.5]);

        $notas = app(CalculadoraNotas::class)->notaDelCorte([$matricula->id], $materia->id, $this->cortes[1]->id);

        $this->assertEqualsWithDelta(52.5, $notas[$matricula->id], 1e-9); // 30 + 22.5
        // Sin todos los cortes no hay semestre ni final.
        $fila = app(CalculadoraNotas::class)->boletinDeMatricula($matricula)->filas[0];
        $this->assertSame(53, $fila->corteRedondeado(1));
        $this->assertNull($fila->semestre(1));
        $this->assertNull($fila->final());
    }

    public function test_seccion_entera_y_solo_cortes_cerrados(): void
    {
        $materia = $this->materia('Geografía', 1);
        $a = $this->matricula();
        $b = $this->matricula();
        $this->notaDeCorte($materia, 1, $a, 80);
        Calificacion::factory()->create(['evaluacion_id' => $this->evaluacion($materia, 2, null, ['nombre' => 'T'])->id, 'matricula_id' => $a->id, 'puntos' => 70]); // todo el acumulativo
        Corte::whereKey($this->cortes[1]->id)->update(['cerrado' => true]);

        $calc = app(CalculadoraNotas::class);
        $todos = $calc->boletinesDeSeccion($this->seccion);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_keys($todos));
        $this->assertSame(80, $todos[$a->id]->filas[0]->corteRedondeado(1));
        $this->assertSame(70, $todos[$a->id]->filas[0]->corteRedondeado(2));
        $this->assertSame(0, $todos[$b->id]->filas[0]->corteRedondeado(1), 'Sin calificar cuenta 0');

        config(['notas.padres_ven_al_cerrar' => true]);
        $familia = $calc->boletinParaFamilia($a);
        $this->assertTrue($familia->soloCerrados);
        $this->assertSame([1 => true], $familia->cortes);
        $this->assertSame(80, $familia->filas[0]->corteRedondeado(1));
        $this->assertNull($familia->filas[0]->corte(2), 'El corte 2 está abierto: los padres aún no lo ven');

        config(['notas.padres_ven_al_cerrar' => false]);
        $this->assertSame(70, $calc->boletinParaFamilia($a)->filas[0]->corteRedondeado(2));
    }

    public function test_el_alumno_acumula_puntos_sin_escalar_y_con_tope_por_componente(): void
    {
        $matricula = $this->matricula();
        $materia = $this->materia('Matemática', 1);
        // A mitad del corte: una tarea de 10 con 8 y el examen aún sin hacer → lleva 8 de 100 (no 56).
        $t1 = $this->evaluacion($materia, 1, $this->acumulativo, ['nombre' => 'Tarea 1', 'puntaje_maximo' => 10]);
        Calificacion::factory()->create(['evaluacion_id' => $t1->id, 'matricula_id' => $matricula->id, 'puntos' => 8]);
        $calc = app(CalculadoraNotas::class);
        $this->assertEqualsWithDelta(8, $calc->notaDelCorte([$matricula->id], $materia->id, $this->cortes[1]->id)[$matricula->id], 1e-9);

        // Aunque lo creado pasara de 70 (datos viejos), el acumulativo no suma más de 70.
        $t2 = $this->evaluacion($materia, 1, $this->acumulativo, ['nombre' => 'Tarea 2', 'puntaje_maximo' => 70]);
        Calificacion::factory()->create(['evaluacion_id' => $t2->id, 'matricula_id' => $matricula->id, 'puntos' => 70]);
        $this->assertEqualsWithDelta(70, $calc->notaDelCorte([$matricula->id], $materia->id, $this->cortes[1]->id)[$matricula->id], 1e-9);
    }

    public function test_promedio_de_la_seccion_por_clase_y_corte(): void
    {
        $a = $this->matricula();
        $b = $this->matricula();
        $retirado = $this->matricula(null, [estado => retirada]);
        $materia = $this->materia(Matemática, 1);
        $t = $this->evaluacion($materia, 1);
        Calificacion::factory()->create([evaluacion_id => $t->id, matricula_id => $a->id, puntos => 70]);
        Calificacion::factory()->create([evaluacion_id => $t->id, matricula_id => $b->id, puntos => 35]);
        Calificacion::factory()->create([evaluacion_id => $t->id, matricula_id => $retirado->id, puntos => 0]);

        $promedios = app(CalculadoraNotas::class)->promediosDeClase([$this->seccion->id], [$materia->id]);

        // Solo los alumnos activos: (70 + 35) / 2.
        $this->assertEqualsWithDelta(52.5, $promedios["{$this->seccion->id}-{$materia->id}-{$this->cortes[1]->id}"], 1e-9);
        $this->assertArrayNotHasKey("{$this->seccion->id}-{$materia->id}-{$this->cortes[2]->id}", $promedios);
    }
}
