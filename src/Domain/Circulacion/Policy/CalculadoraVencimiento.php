<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Policy;

use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * Calcula la fecha de vencimiento sugerida según tipo de material y fin de periodo (RF-32).
 */
final class CalculadoraVencimiento
{
    public static function sugerir(?TipoMaterial $tipo, ReglasPrestamoConfig $reglas, string $hoy): string
    {
        if ($tipo !== null && $tipo->hastaFinPeriodo) {
            $fin = $reglas->finPeriodoAcademico;
            if (FechaCalendario::esValida($fin) && $fin >= $hoy) {
                return $fin;
            }
        }
        $dias = $tipo !== null ? max(1, $tipo->diasPrestamo) : 2;
        return FechaCalendario::sumarDias($hoy, $dias);
    }

    public static function sugerirRenovacion(string $fechaPrestamo, string $fechaVencimientoActual, string $hoy): string
    {
        $base = max($hoy, $fechaVencimientoActual);
        $dias = max(1, FechaCalendario::diasEntre(substr($fechaPrestamo, 0, 10), $fechaVencimientoActual));
        return FechaCalendario::sumarDias($base, $dias);
    }
}
