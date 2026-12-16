<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Policy\PoliticaContrasena;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-03: Cambiar contraseña propia (RF-04, RF-43).
 */
final class CambiarClave
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly PasswordHasherInterface $hasher,
    ) {
    }

    public function ejecutar(Usuario $usuario, string $claveActual, string $claveNueva, string $confirmacion): void
    {
        $registro = $this->usuarios->buscarPorId((int)$usuario->id());
        if ($registro === null) {
            throw new NotFoundException('Usuario no encontrado.');
        }

        if (!$this->hasher->verify($claveActual, $registro->claveHash())) {
            throw new ValidationException(['actual' => 'La contraseña actual no es correcta.'], 'La contraseña actual no es correcta.');
        }
        if ($claveActual === $claveNueva) {
            throw new ValidationException(['clave' => 'La nueva contraseña debe ser distinta de la actual.'], 'La nueva contraseña debe ser distinta de la actual.');
        }

        $error = PoliticaContrasena::validar($claveNueva, $confirmacion, $registro->dni());
        if ($error !== null) {
            throw new ValidationException(['clave' => $error], $error);
        }

        $this->usuarios->actualizarClave((int)$registro->id(), $this->hasher->hash($claveNueva), false);
    }
}
