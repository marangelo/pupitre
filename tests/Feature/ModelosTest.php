<?php

namespace Tests\Feature;

use App\Enums\EstadoMatricula;
use App\Enums\MetodoPago;
use App\Enums\Sexo;
use App\Enums\TipoConcepto;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Alumno;
use App\Models\AlumnoEncargado;
use App\Models\Asignacion;
use App\Models\AsistenciaCorte;
use App\Models\Calificacion;
use App\Models\Cargo;
use App\Models\ComponenteNota;
use App\Models\ConceptoCobro;
use App\Models\Corte;
use App\Models\Docente;
use App\Models\Encargado;
use App\Models\Escala;
use App\Models\EscalaNivel;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Models\Semestre;
use App\Models\Tarifa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Crea cada modelo con su factory contra el esquema real (db_acm_tests) y recorre
 * cada relación una vez, para probar que el mapeo coincide con las tablas.
 */
class ModelosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_estructura_academica(): void
    {
        $periodo = PeriodoLectivo::factory()->anio(2031)->create();
        $grado = Grado::factory()->create();
        $seccion = Seccion::factory()->for($grado)->for($periodo, 'periodo')->create();
        $escala = Escala::factory()->create();
        $nivel = EscalaNivel::factory()->for($escala)->rango('AA', 'Aprendizaje Avanzado', 90, 100)->create();
        $materia = Materia::factory()->for($escala)->create();
        $grado->materias()->attach($materia);

        $this->assertSame('2031', $periodo->fresh()->nombre);
        $this->assertSame('60.00', $periodo->fresh()->nota_minima);
        $this->assertTrue($seccion->grado->is($grado));
        $this->assertTrue($seccion->periodo->is($periodo));
        $this->assertTrue($periodo->secciones->contains($seccion));
        $this->assertTrue($grado->secciones->contains($seccion));
        $this->assertTrue($grado->materias->contains($materia));
        $this->assertTrue($materia->grados->contains($grado));
        $this->assertTrue($materia->escala->is($escala));
        $this->assertTrue($escala->materias->contains($materia));
        $this->assertTrue($escala->niveles->contains($nivel));
        $this->assertTrue($nivel->escala->is($escala));
    }

    public function test_personas_y_usuarios(): void
    {
        $encargado = Encargado::factory()->conUsuario()->create();
        $alumno = Alumno::factory()->femenino()->conEncargado($encargado, 'padre', true, false)->create();
        $docente = Docente::factory()->conUsuario()->create();

        $alumno = $alumno->fresh();
        $this->assertSame(Sexo::Femenino, $alumno->sexo);
        $this->assertTrue($alumno->activo);
        $this->assertNotNull($alumno->creado_en);

        $vinculo = $alumno->encargados->first();
        $this->assertTrue($vinculo->is($encargado));
        $this->assertInstanceOf(AlumnoEncargado::class, $vinculo->pivot);
        $this->assertSame('padre', $vinculo->pivot->parentesco);
        $this->assertTrue($vinculo->pivot->es_principal);
        $this->assertFalse($vinculo->pivot->acceso_en_linea);
        $this->assertTrue($encargado->alumnos->contains($alumno));

        $this->assertTrue($encargado->usuario->encargado->is($encargado));
        $this->assertTrue($docente->usuario->docente->is($docente));
        $this->assertTrue($docente->activo);
    }

    public function test_matricula_asignaciones_y_guias(): void
    {
        $matricula = Matricula::factory()->create();
        $seccion = $matricula->seccion;

        $this->assertSame($seccion->periodo_id, $matricula->periodo_id);
        $this->assertSame(EstadoMatricula::Activa, $matricula->fresh()->estado);
        $this->assertTrue($matricula->alumno->matriculas->contains($matricula));
        $this->assertTrue($matricula->periodo->matriculas->contains($matricula));
        $this->assertTrue($seccion->matriculas->contains($matricula));
        $this->assertTrue(Matricula::activas()->whereKey($matricula->id)->exists());

        $retirada = Matricula::factory()->for($seccion)->retirada()->create();
        $this->assertSame(EstadoMatricula::Retirada, $retirada->fresh()->estado);
        $this->assertFalse(Matricula::activas()->whereKey($retirada->id)->exists());

        $vieja = Asignacion::factory()->for($seccion)->finalizada()->create();
        $actual = Asignacion::factory()->for($seccion)->for($vieja->materia)->create(['fecha_inicio' => $vieja->fecha_fin->addDay()]);
        $this->assertTrue($actual->seccion->is($seccion));
        $this->assertTrue($actual->docente->asignaciones->contains($actual));
        $this->assertTrue($actual->materia->asignaciones->contains($actual));
        $this->assertSame(2, $seccion->asignaciones()->count());
        $this->assertEquals([$actual->id], $seccion->asignaciones()->vigentes($actual->fecha_inicio)->pluck('id')->all());
        $this->assertEquals([$vieja->id], $seccion->asignaciones()->vigentes($vieja->fecha_inicio)->pluck('id')->all());

        $guia = SeccionGuia::factory()->for($seccion)->create();
        $this->assertTrue($guia->seccion->guias->contains($guia));
        $this->assertTrue($guia->docente->guias->contains($guia));
        $this->assertTrue(SeccionGuia::vigentes($guia->fecha_inicio)->whereKey($guia->id)->exists());
    }

    public function test_notas(): void
    {
        $semestre = Semestre::factory()->segundo()->create();
        $corte = Corte::factory()->for($semestre)->segundo()->cerrado()->create();
        $this->assertSame(4, $corte->numero);
        $this->assertTrue($corte->fresh()->cerrado);
        $this->assertTrue($semestre->periodo->semestres->contains($semestre));
        $this->assertTrue($semestre->cortes->contains($corte));
        $this->assertTrue($corte->semestre->is($semestre));
        $this->assertTrue($semestre->periodo->cortes->contains($corte));

        $calificacion = Calificacion::factory()->modificada()->create();
        $evaluacion = $calificacion->evaluacion;
        $periodoId = $evaluacion->seccion->periodo_id;

        // Sección, corte, componente y matrícula del mismo año.
        $this->assertSame($periodoId, $evaluacion->corte->semestre->periodo_id);
        $this->assertSame($periodoId, $evaluacion->componente->periodo_id);
        $this->assertSame($evaluacion->seccion_id, $calificacion->matricula->seccion_id);
        $this->assertLessThanOrEqual((float) $evaluacion->puntaje_maximo, (float) $calificacion->puntos);

        $this->assertTrue($evaluacion->seccion->evaluaciones->contains($evaluacion));
        $this->assertTrue($evaluacion->materia->evaluaciones->contains($evaluacion));
        $this->assertTrue($evaluacion->corte->evaluaciones->contains($evaluacion));
        $this->assertTrue($evaluacion->componente->evaluaciones->contains($evaluacion));
        $this->assertTrue($evaluacion->componente->periodo->componentesNota->contains($evaluacion->componente));
        $this->assertInstanceOf(Usuario::class, $evaluacion->creador);
        $this->assertTrue($evaluacion->calificaciones->contains($calificacion));
        $this->assertTrue($calificacion->matricula->calificaciones->contains($calificacion));
        $this->assertInstanceOf(Usuario::class, $calificacion->registrador);
        $this->assertInstanceOf(Usuario::class, $calificacion->modificador);
        $this->assertNotNull($calificacion->fresh()->registrado_en);

        $componentes = [
            ComponenteNota::factory()->acumulativo()->for($semestre->periodo, 'periodo')->create(),
            ComponenteNota::factory()->examen()->for($semestre->periodo, 'periodo')->create(),
        ];
        $this->assertEquals(100, $semestre->periodo->componentesNota()->sum('porcentaje'));
        $this->assertSame('70.00', $componentes[0]->fresh()->porcentaje);

        $asistencia = AsistenciaCorte::factory()->create();
        $this->assertSame($asistencia->matricula->periodo_id, $asistencia->corte->semestre->periodo_id);
        $this->assertTrue($asistencia->matricula->asistencias->contains($asistencia));
        $this->assertTrue($asistencia->corte->asistencias->contains($asistencia));
        $this->assertInstanceOf(Usuario::class, $asistencia->registrador);
    }

    public function test_cobros_y_pagos(): void
    {
        $tarifa = Tarifa::factory()->create();
        $this->assertSame(TipoConcepto::Mensualidad, $tarifa->concepto->tipo);
        $this->assertTrue($tarifa->concepto->tarifas->contains($tarifa));
        $this->assertTrue($tarifa->periodo->tarifas->contains($tarifa));
        $this->assertTrue($tarifa->grado->tarifas->contains($tarifa));

        $costo = ActividadCosto::factory()->paraSeccion()->paraSexo(Sexo::Masculino)->create();
        $this->assertSame($costo->actividad->periodo_id, $costo->seccion->periodo_id);
        $this->assertNull($costo->grado);
        $this->assertTrue($costo->actividad->costos->contains($costo));
        $this->assertTrue($costo->concepto->actividadCostos->contains($costo));
        $this->assertTrue($costo->seccion->actividadCostos->contains($costo));
        $porGrado = ActividadCosto::factory()->paraGrado()->create();
        $this->assertTrue($porGrado->grado->actividadCostos->contains($porGrado));

        $matricula = Matricula::factory()->create();
        $mensualidad = Cargo::factory()->for($matricula)->mensualidad('2031-03')->conDescuento()->create();
        $paseo = Cargo::factory()->for($matricula)->deActividad()->create();
        $anulado = Cargo::factory()->for($matricula)->anulado()->create();

        $this->assertSame('2031-03-01', $mensualidad->fresh()->mes->toDateString());
        $this->assertSame($matricula->periodo_id, $paseo->actividad->periodo_id);
        $this->assertTrue($paseo->actividad->cargos->contains($paseo));
        $this->assertTrue($mensualidad->concepto->cargos->contains($mensualidad));
        $this->assertSame(3, $matricula->cargos()->count());
        $this->assertSame(2, $matricula->cargos()->noAnulados()->count());
        $this->assertTrue($anulado->fresh()->anulado);

        $pago = Pago::factory()->deEncargado()->porTransferencia()->create();
        $detalle = PagoDetalle::factory()->for($pago)->for($mensualidad)->create();
        PagoDetalle::factory()->for($pago)->for($paseo)->create(['monto_aplicado' => 1]);

        $this->assertSame(MetodoPago::Transferencia, $pago->fresh()->metodo);
        $this->assertTrue($pago->encargado->pagos->contains($pago));
        $this->assertInstanceOf(Usuario::class, $pago->registrador);
        $this->assertNull($pago->anulador);
        $this->assertCount(2, $pago->detalles);
        $this->assertTrue($detalle->pago->is($pago));
        $this->assertTrue($detalle->cargo->is($mensualidad));
        $this->assertTrue($mensualidad->detalles->first()->pago->is($pago));
        $this->assertEquals($detalle->monto_aplicado, $pago->cargos->firstWhere('id', $mensualidad->id)->pivot->monto_aplicado);
        $this->assertTrue($mensualidad->pagos->contains($pago));

        // save() de un detalle cambia solo su fila (llave compuesta pago_id + cargo_id).
        $detalle->update(['monto_aplicado' => 2]);
        $this->assertEquals(['1.00', '2.00'], $pago->detalles()->orderBy('monto_aplicado')->pluck('monto_aplicado')->map(fn ($m) => (string) $m)->all());

        $anuladoPago = Pago::factory()->anulado()->create();
        $this->assertInstanceOf(Usuario::class, $anuladoPago->anulador);
        $this->assertFalse(Pago::noAnulados()->whereKey($anuladoPago->id)->exists());
        $this->assertTrue(Pago::noAnulados()->whereKey($pago->id)->exists());

        $this->assertFalse(ConceptoCobro::factory()->inactivo()->create()->fresh()->activo);
        $this->assertTrue(Actividad::factory()->obligatoria()->create()->fresh()->obligatoria);
    }
}
