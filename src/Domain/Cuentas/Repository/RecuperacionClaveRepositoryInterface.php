<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Repository;

use Biblioteca\Domain\Cuentas\Entity\TokenRecuperacion;

interface RecuperacionClaveRepositoryInterface
{
    public function invalidarActivosDeUsuario(int $usuarioId): void;

    public function crear(int $usuarioId, string $tokenHash, string $expiraEn): void;

    public function buscarVigentePorHash(string $tokenHash, string $ahoraSql): ?TokenRecuperacion;

    public function marcarUsado(int $id): void;
}
