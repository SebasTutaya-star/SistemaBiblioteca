<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;

/**
 * CU-09: Restablecer contraseña de cuenta al DNI y limpiar bloqueo (RF-44).
 */
final class RestablecerClaveUsuario
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly PasswordHasherInterface $hasher,
    ) {
    }

    public function ejecutar(int $usuarioId): Usuario
    {
        $objetivo = $this->usuarios->buscarPorId($usuarioId);
        if ($objetivo === null) {
            throw new NotFoundException('Usuario no encontrado.');
        }

        $this->usuarios->actualizarClave(
            $usuarioId,
            $this->hasher->hash($objetivo->dni()),
            true,
            true,
        );

        return $objetivo;
    }
}
