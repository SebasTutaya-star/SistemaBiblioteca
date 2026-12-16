<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Policy;

use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * Reglas puras de renovación de préstamo (RF-35, RF-55).
 */
final class PoliticaRenovacion
{
    public const MIN_LONGITUD_JUSTIFICACION = 5;

    public static function validar(string $fechaVencimientoActual, string $fechaNueva, string $justificacion, string $hoy): ?string
    {
        if (!FechaCalendario::esValida($fechaNueva)) {
            return 'Indique la nueva fecha de devolución.';
        }
        $siguienteAlVencimiento = FechaCalendario::sumarDias($fechaVencimientoActual, 1);
        $minimo = max($hoy, $siguienteAlVencimiento);
        if ($fechaNueva < $minimo) {
            return 'La nueva fecha debe ser posterior a la fecha de devolución actual y no anterior a hoy.';
        }
        if (mb_strlen(trim($justificacion)) < self::MIN_LONGITUD_JUSTIFICACION) {
            return 'Escriba la justificación presentada por el lector.';
        }
        return null;
    }
}
