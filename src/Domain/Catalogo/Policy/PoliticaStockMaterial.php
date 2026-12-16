<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Policy;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Enum\AccionEstadoMaterial;

/**
 * Reglas de integridad sobre estados y cantidades de ejemplares (RF-49, RF-50).
 */
final class PoliticaStockMaterial
{
    public static function validarCambioCantidadTotal(Material $material, int $nuevaCantidadTotal): ?string
    {
        if ($nuevaCantidadTotal < 1) {
            return 'La cantidad debe ser un número entero mayor o igual a 1.';
        }
        $minimo = $material->minimoTotalPermitido();
        if ($nuevaCantidadTotal < $minimo) {
            return "No puede ser menor que $minimo (ejemplares prestados, deteriorados y perdidos). Para dar de baja copias use «Estados y cantidades».";
        }
        return null;
    }

    public static function validarAccionEstado(Material $material, AccionEstadoMaterial $accion, int $cantidad, string $observacion): ?string
    {
        if ($accion === AccionEstadoMaterial::Inactivar) {
            return trim($observacion) === '' ? 'Indique el motivo de la inactivación.' : null;
        }
        if ($accion === AccionEstadoMaterial::Activar) {
            return null;
        }

        if ($cantidad < 1) {
            return 'Indique una cantidad mayor que cero.';
        }

        $disp = $material->disponibles();
        $det = $material->cantidadDeteriorada;
        $per = $material->cantidadPerdida;

        return match ($accion) {
            AccionEstadoMaterial::Deterioro, AccionEstadoMaterial::Perdida =>
                $cantidad > $disp
                    ? "Solo hay $disp ejemplar(es) disponible(s) en la biblioteca. Los prestados se registran desde la devolución."
                    : null,
            AccionEstadoMaterial::Reparado =>
                $cantidad > $det ? "Solo hay $det ejemplar(es) deteriorado(s)." : null,
            AccionEstadoMaterial::Baja => match (true) {
                $cantidad > $det => "Solo hay $det ejemplar(es) deteriorado(s).",
                $cantidad >= $material->cantidadTotal => 'No puede dar de baja todos los ejemplares; si el material ya no se usará, inactívelo.',
                default => null,
            },
            AccionEstadoMaterial::Reposicion =>
                $cantidad > $per ? "Solo hay $per ejemplar(es) perdido(s)." : null,
        };
    }
}
