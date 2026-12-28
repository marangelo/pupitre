<?php

namespace App\Servicios\Landing;

use Illuminate\Support\Carbon;

/**
 * Texto de la campaña de inscripciones del landing según la fecha (config landing.campana).
 *
 *  - Del 1 de noviembre (campana.desde) al 31 de enero: campaña del ciclo que empieza,
 *    «Ciclo escolar 2027». En noviembre y diciembre es el año siguiente; en enero, el año en curso.
 *  - Desde el 1 de febrero (campana.hasta) y hasta octubre: mensaje general, «Todo el año»
 *    (el colegio recibe alumnos en cualquier momento).
 *
 * Se calcula en cada visita, así que funciona aunque la configuración esté en caché.
 */
final class Campana
{
    /** @return array{activa: bool, etiqueta: string, ciclo: string, llamado: string, de_ciclo: bool} */
    public function actual(?Carbon $hoy = null): array
    {
        $hoy = ($hoy ?? Carbon::today())->copy()->startOfDay();
        $c = config('landing.campana');
        $dia = $hoy->format('m-d');

        $anio = match (true) {
            $dia >= $c['desde'] => $hoy->year + 1, // noviembre y diciembre: el ciclo que viene
            $dia < $c['hasta'] => $hoy->year,      // enero: el ciclo que está por empezar
            default => null,                       // el resto del año: mensaje general
        };

        return [
            'activa' => (bool) $c['activa'],
            'etiqueta' => $c['etiqueta'],
            'ciclo' => $anio ? str_replace(':anio', (string) $anio, $c['ciclo']) : $c['general']['ciclo'],
            'llamado' => $anio ? $c['llamado'] : $c['general']['llamado'],
            'de_ciclo' => $anio !== null,
        ];
    }
}
