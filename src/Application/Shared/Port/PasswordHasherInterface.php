<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface PasswordHasherInterface
{
    public function hash(string $textoPlano): string;

    public function verify(string $textoPlano, string $hash): bool;

    public function needsRehash(string $hash): bool;
}
