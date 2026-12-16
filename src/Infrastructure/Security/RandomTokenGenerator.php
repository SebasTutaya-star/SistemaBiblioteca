<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Security;

use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;

final class RandomTokenGenerator implements TokenGeneratorInterface
{
    public function generarHex(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public function sha256(string $valor): string
    {
        return hash('sha256', $valor);
    }
}
