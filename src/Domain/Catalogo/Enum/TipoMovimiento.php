<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Enum;

enum TipoMovimiento: string
{
    case Alta = 'alta';
    case Importacion = 'importacion';
    case AjusteCantidad = 'ajuste_cantidad';
    case Deterioro = 'deterioro';
    case Reparado = 'reparado';
    case Perdida = 'perdida';
    case Reposicion = 'reposicion';
    case Inactivar = 'inactivar';
    case Activar = 'activar';
    case Edicion = 'edicion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alta           => 'Registro',
            self::Importacion    => 'Importación',
            self::AjusteCantidad => 'Ajuste de cantidad',
            self::Deterioro      => 'Deteriorado',
            self::Reparado       => 'Recuperado/reparado',
            self::Perdida        => 'Pérdida',
            self::Reposicion     => 'Reposición',
            self::Inactivar      => 'Inactivado',
            self::Activar        => 'Reactivado',
            self::Edicion        => 'Edición',
        };
    }
}
