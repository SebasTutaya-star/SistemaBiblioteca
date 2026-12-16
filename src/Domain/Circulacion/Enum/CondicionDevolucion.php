<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Enum;

enum CondicionDevolucion: string
{
    case Bueno = 'bueno';
    case Deteriorado = 'deteriorado';
    case Perdido = 'perdido';
}
