<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Enum;

enum Rol: string
{
    case Admin = 'admin';
    case Bibliotecaria = 'bibliotecaria';
    case Auxiliar = 'auxiliar';
    case Lector = 'lector';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Admin         => 'Administrador',
            self::Bibliotecaria => 'Bibliotecaria',
            self::Auxiliar      => 'Auxiliar',
            self::Lector        => 'Lector',
        };
    }

    public function esPersonal(): bool
    {
        return $this !== self::Lector;
    }
}
