<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Anuales\Policy;

use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * Reglas puras de validación de fechas para el módulo de préstamos anuales (RF-60, RF-62, RF-64).
 */
final class PoliticaFechasAnuales
{
    public static function validarFechaEntrega(string $fechaEntrega, int $anioAsignado, string $hoy): ?string
    {
        $inicioAnio = sprintf('%04d-01-01', $anioAsignado);
        if (!FechaCalendario::esValida($fechaEntrega) || $fechaEntrega > $hoy || $fechaEntrega < $inicioAnio) {
            return 'Indique una fecha de entrega desde el inicio del año asignado hasta hoy.';
        }
        return null;
    }

    public static function validarFechaRecepcion(string $fechaRecepcion, string $fechaEntrega, string $hoy): ?string
    {
        if (!FechaCalendario::esValida($fechaRecepcion) || $fechaRecepcion < $fechaEntrega || $fechaRecepcion > $hoy) {
            return 'La fecha debe estar entre la entrega del libro y hoy.';
        }
        return null;
    }

    public static function validarEdicionFecha(
        string $fecha,
        string $fechaMinima,
        bool $esDevolucionReal,
        string $hoy,
        string $fechaMinimaLegible,
    ): ?string {
        if (!FechaCalendario::esValida($fecha) || $fecha < $fechaMinima || ($esDevolucionReal && $fecha > $hoy)) {
            return $esDevolucionReal
                ? 'Indique una fecha entre la entrega del libro y hoy.'
                : 'Indique una fecha límite igual o posterior a ' . $fechaMinimaLegible . '.';
        }
        return null;
    }
}
