<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Enum;

enum EstadoPrestamo: string
{
    case Activo = 'activo';
    case Devuelto = 'devuelto';
    case Perdido = 'perdido';
    case Repuesto = 'repuesto';
}
