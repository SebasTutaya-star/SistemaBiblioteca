<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Policy\PoliticaBloqueoAcceso;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

/**
 * CU-01: Iniciar sesión con correo institucional y contraseña (RF-01, RF-03, RF-43).
 */
final class IniciarSesion
{
    private const DUMMY_HASH = '$2y$10$IkiFuIrHi7U.eEHBJcDmpu5o1NZ/dDD3ezgcQzI4vge5o9emI1JSa';

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly PasswordHasherInterface $hasher,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{ok: bool, usuario: ?Usuario, error: ?string} */
    public function ejecutar(string $correo, string $clave): array
    {
        $correoNorm = mb_strtolower(trim($correo), 'UTF-8');
        $usuario = $this->usuarios->buscarPorCorreo($correoNorm);
        $errorGenerico = 'Correo o contraseña incorrectos.';

        if ($usuario === null) {
            $this->hasher->verify($clave, self::DUMMY_HASH);
            return ['ok' => false, 'usuario' => null, 'error' => $errorGenerico];
        }

        $ahora = $this->clock->ahora();
        if (PoliticaBloqueoAcceso::estaBloqueado($usuario->bloqueadoHasta(), $ahora)) {
            return [
                'ok'      => false,
                'usuario' => null,
                'error'   => 'Demasiados intentos fallidos. Espere ' . PoliticaBloqueoAcceso::MINUTOS_BLOQUEO . ' minutos e intente nuevamente.',
            ];
        }

        if (!$this->hasher->verify($clave, $usuario->claveHash())) {
            $estadoFallo = PoliticaBloqueoAcceso::registrarFallo($usuario->intentosFallidos(), $ahora);
            $this->usuarios->registrarIntentoFallido(
                (int)$usuario->id(),
                $estadoFallo['intentos'],
                $estadoFallo['bloqueado_hasta'],
            );
            return ['ok' => false, 'usuario' => null, 'error' => $errorGenerico];
        }

        if (!$usuario->estaActivo()) {
            return [
                'ok'      => false,
                'usuario' => null,
                'error'   => 'Su cuenta está desactivada. Comuníquese con el Administrador.',
            ];
        }

        $nuevoHash = $this->hasher->needsRehash($usuario->claveHash())
            ? $this->hasher->hash($clave)
            : null;
        $this->usuarios->registrarAccesoExitoso((int)$usuario->id(), $ahora, $nuevoHash);

        return ['ok' => true, 'usuario' => $usuario, 'error' => null];
    }
}
