<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Security;

use Biblioteca\Application\Shared\Port\PasswordHasherInterface;

final class NativePasswordHasher implements PasswordHasherInterface
{
    public function hash(string $textoPlano): string
    {
        return password_hash($textoPlano, PASSWORD_DEFAULT);
    }

    public function verify(string $textoPlano, string $hash): bool
    {
        return password_verify($textoPlano, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }
}
