<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Policy;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Circulacion\ValueObject\ResultadoValidacionPrestamo;
use Biblioteca\Domain\Circulacion\ValueObject\SituacionLector;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * Reglas puras de préstamo (RF-28, RF-29, RF-30, RF-31, RF-32, RF-54).
 * Cero dependencias de infraestructura: recibe todas las entidades/VOs por parámetro.
 */
final class PoliticaPrestamo
{
    public static function limiteLector(Usuario $lector, ReglasPrestamoConfig $reglas): int
    {
        return $lector->esDocente()
            ? $reglas->maxPrestamosDocente
            : $reglas->maxPrestamosEstudiante;
    }

    public static function validar(
        ?Usuario $lector,
        ?Material $material,
        string $fechaVencimiento,
        string $hoy,
        ReglasPrestamoConfig $reglas,
        ?SituacionLector $situacionLector = null,
        bool $lectorTieneMismoMaterialActivo = false,
    ): ResultadoValidacionPrestamo {
        $err = [];
        $adv = [];

        if ($lector === null) {
            $err[] = 'Seleccione un lector válido.';
        } elseif (!$lector->esLector()) {
            $err[] = 'Solo se puede prestar a cuentas de Lector (estudiante o docente).';
        } elseif (!$lector->estaActivo()) {
            $err[] = 'La cuenta del lector está desactivada.';
        }

        if ($material === null) {
            $err[] = 'Seleccione un material válido.';
        } elseif (!$material->activo) {
            $err[] = 'El material está inactivo y no puede prestarse.';
        } elseif ($material->disponibles() < 1) {
            $err[] = 'No hay ejemplares disponibles de este material.';
        } elseif ($material->disponibles() === 1) {
            $adv[] = 'Queda un único ejemplar disponible de «' . $material->titulo . '». Confirme si desea prestarlo.';
        }

        if (!FechaCalendario::esValida($fechaVencimiento)) {
            $err[] = 'Indique una fecha de devolución válida.';
        } elseif ($fechaVencimiento < $hoy) {
            $err[] = 'La fecha de devolución no puede ser anterior a hoy.';
        }

        if ($lector !== null && $lector->esLector() && $situacionLector !== null) {
            if ($situacionLector->vencidos > 0 && $reglas->bloquearConVencidos) {
                $err[] = 'El lector tiene ' . $situacionLector->vencidos . ' préstamo(s) vencido(s). Debe regularizar antes de un nuevo préstamo.';
            }
            if ($situacionLector->perdidos > 0 && $reglas->bloquearConPerdidos) {
                $err[] = 'El lector tiene ' . $situacionLector->perdidos . ' libro(s) perdido(s) pendiente(s) de reposición.';
            }
            $max = self::limiteLector($lector, $reglas);
            if ($max > 0 && $situacionLector->activos >= $max) {
                $tipo = $lector->esDocente() ? 'docentes' : 'estudiantes';
                $err[] = "El lector ya tiene {$situacionLector->activos} préstamo(s) activo(s). El máximo para $tipo es $max.";
            }
            if ($material !== null && $lectorTieneMismoMaterialActivo) {
                $adv[] = 'El lector ya tiene prestado un ejemplar de este mismo material.';
            }
        }

        return new ResultadoValidacionPrestamo($err, $adv);
    }
}
