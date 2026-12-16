<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Enum;

enum AccionEstadoMaterial: string
{
    case Deterioro = 'deterioro';
    case Reparado = 'reparado';
    case Baja = 'baja';
    case Perdida = 'perdida';
    case Reposicion = 'reposicion';
    case Inactivar = 'inactivar';
    case Activar = 'activar';

    /** @return array<string, array{0: string, 1: string}> */
    public static function catalogoAccionesCantidad(): array
    {
        return [
            self::Deterioro->value  => ['Marcar ejemplares como deteriorados', 'Se retiran de los disponibles (no se prestan).'],
            self::Reparado->value   => ['Ejemplares deteriorados recuperados', 'Vuelven a estar disponibles.'],
            self::Baja->value       => ['Dar de baja ejemplares deteriorados', 'Se descuentan del total; el registro conserva el historial.'],
            self::Perdida->value    => ['Registrar ejemplares perdidos (fuera de préstamo)', 'Ej.: faltante detectado en inventario.'],
            self::Reposicion->value => ['Ejemplares perdidos repuestos o encontrados', 'Vuelven a estar disponibles.'],
        ];
    }
}
