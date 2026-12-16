<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Domain\Cuentas\Entity\TokenRecuperacion;
use Biblioteca\Domain\Cuentas\Policy\PoliticaContrasena;
use Biblioteca\Domain\Cuentas\Repository\RecuperacionClaveRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-06: Restablecer contraseña desde enlace enviado por correo (RF-05).
 */
final class RestablecerClave
{
    public function __construct(
        private readonly RecuperacionClaveRepositoryInterface $tokens,
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly TokenGeneratorInterface $generador,
        private readonly PasswordHasherInterface $hasher,
        private readonly ClockInterface $clock,
    ) {
    }

    public function verificarToken(string $tokenPlano): ?TokenRecuperacion
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $tokenPlano)) {
            return null;
        }
        return $this->tokens->buscarVigentePorHash($this->generador->sha256($tokenPlano), $this->clock->ahoraSql());
    }

    public function ejecutar(string $tokenPlano, string $claveNueva, string $confirmacion): void
    {
        $registro = $this->verificarToken($tokenPlano);
        if ($registro === null) {
            throw new NotFoundException('El enlace no es válido o ya expiró. Solicite uno nuevo.');
        }

        $error = PoliticaContrasena::validar($claveNueva, $confirmacion, $registro->usuarioDni);
        if ($error !== null) {
            throw new ValidationException(['clave' => $error], $error);
        }

        $this->usuarios->actualizarClave($registro->usuarioId, $this->hasher->hash($claveNueva), false, true);
        $this->tokens->marcarUsado($registro->id);
    }
}
