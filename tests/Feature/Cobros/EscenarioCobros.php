<?php

namespace Tests\Feature\Cobros;

use App\Enums\Sexo;
use App\Models\Alumno;
use App\Models\Cargo;
use App\Models\ConceptoCobro;
use App\Models\Encargado;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Tarifa;

/** Datos inventados para las pruebas de cobros: un año (feb–nov 2031), un grado, una sección y tarifas. */
trait EscenarioCobros
{
    protected PeriodoLectivo $periodo;

    protected Grado $grado;

    protected Seccion $seccion;

    protected ConceptoCobro $cMatricula;

    protected ConceptoCobro $cPapeleria;

    protected ConceptoCobro $cMensualidad;

    protected function escenario(): void
    {
        $this->periodo = PeriodoLectivo::factory()->create(['fecha_inicio' => '2031-02-01', 'fecha_fin' => '2031-11-30']);
        $this->grado = Grado::factory()->create();
        $this->seccion = Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $this->periodo->id]);

        $this->cMatricula = ConceptoCobro::factory()->matricula()->create();
        $this->cPapeleria = ConceptoCobro::factory()->papeleria()->create();
        $this->cMensualidad = ConceptoCobro::factory()->mensualidad()->create();

        foreach ([[$this->cMatricula, 500], [$this->cPapeleria, 300], [$this->cMensualidad, 1000]] as [$c, $monto]) {
            Tarifa::factory()->create(['concepto_id' => $c->id, 'periodo_id' => $this->periodo->id, 'grado_id' => $this->grado->id, 'monto' => $monto]);
        }
    }

    protected function matricula(array $alumno = [], ?Seccion $seccion = null, ?Encargado $encargado = null): Matricula
    {
        $f = Alumno::factory();
        if ($encargado) {
            $f = $f->conEncargado($encargado);
        }
        $a = $f->create($alumno + ['sexo' => Sexo::Femenino]);

        return Matricula::factory()->create(['alumno_id' => $a->id, 'seccion_id' => ($seccion ?? $this->seccion)->id]);
    }

    protected function cargo(Matricula $m, float $monto = 1000, array $extra = []): Cargo
    {
        return Cargo::factory()->create(['matricula_id' => $m->id, 'concepto_id' => ConceptoCobro::factory()->create()->id, 'monto' => $monto] + $extra);
    }

    /** @param  array<int, float>  $aplicar  cargo_id => monto */
    protected function pago(array $aplicar, bool $anulado = false): Pago
    {
        $p = $anulado ? Pago::factory()->anulado()->create() : Pago::factory()->create();
        foreach ($aplicar as $cargoId => $monto) {
            PagoDetalle::create(['pago_id' => $p->id, 'cargo_id' => $cargoId, 'monto_aplicado' => $monto]);
        }

        return $p;
    }
}
