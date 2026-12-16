<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Entity;

final class TokenRecuperacion
{
    public function __construct(
        public readonly int $id,
        public readonly int $usuarioId,
        public readonly string $usuarioDni,
        public readonly string $tokenHash,
        public readonly string $expiraEn,
        public readonly bool $usado,
    ) {
    }
}
