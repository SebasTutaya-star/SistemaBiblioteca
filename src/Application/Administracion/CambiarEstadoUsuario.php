<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;

/**
 * CU-08: Activar o desactivar cuenta de usuario (RF-07).
 */
final class CambiarEstadoUsuario
{
    public function __construct(private readonly UsuarioRepositoryInterface $usuarios)
    {
    }

    /** @return array{usuario: Usuario, nuevo_activo: bool} */
    public function ejecutar(int $usuarioId, int $actorId): array
    {
        $objetivo = $this->usuarios->buscarPorId($usuarioId);
        if ($objetivo === null) {
            throw new NotFoundException('Usuario no encontrado.');
        }
        if ($usuarioId === $actorId) {
            throw new ConflictException('No puede desactivar su propia cuenta.');
        }

        $nuevoEstado = !$objetivo->estaActivo();
        $this->usuarios->cambiarEstadoActivo($usuarioId, $nuevoEstado);

        return ['usuario' => $objetivo, 'nuevo_activo' => $nuevoEstado];
    }
}
