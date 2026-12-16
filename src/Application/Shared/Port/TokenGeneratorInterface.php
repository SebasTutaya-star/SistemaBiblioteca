<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface TokenGeneratorInterface
{
    public function generarHex(int $bytes = 32): string;

    public function sha256(string $valor): string;
}
