<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Enum;

enum TipoLector: string
{
    case Estudiante = 'estudiante';
    case Docente = 'docente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Estudiante => 'Estudiante',
            self::Docente    => 'Docente',
        };
    }
}
