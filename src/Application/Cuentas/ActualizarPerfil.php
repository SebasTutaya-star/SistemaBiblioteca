<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\AuthorizationException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\Dni;

/**
 * CU-04: Editar DNI, nombres y apellidos del perfil propio del personal (RF-45).
 */
final class ActualizarPerfil
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly bool $forzarCambioClaveInicial = true,
    ) {
    }

    public function ejecutar(Usuario $usuario, string $dni, string $nombres, string $apellidos): void
    {
        $esPersonal = $usuario->esPersonal();
        $cambioObligatorio = $usuario->debeCambiarClave() && $this->forzarCambioClaveInicial;
        if (!$esPersonal || $cambioObligatorio) {
            $msg = $esPersonal
                ? 'Cambia tu contraseña temporal para editar tu perfil.'
                : 'Tu cuenta no tiene permiso para editar estos datos.';
            throw new AuthorizationException($msg);
        }

        $dni = trim($dni);
        $nombres = trim($nombres);
        $apellidos = trim($apellidos);
        $errores = [];

        if (!Dni::esValido($dni)) {
            $errores['dni'] = 'El DNI debe tener entre 8 y 12 dígitos.';
        } elseif ($this->usuarios->existeDni($dni, (int)$usuario->id())) {
            $errores['dni'] = 'Ya existe un usuario con ese DNI.';
        }

        if ($nombres === '' || mb_strlen($nombres) > 100) {
            $errores['nombres'] = 'Escribe entre 1 y 100 caracteres.';
        }
        if ($apellidos === '' || mb_strlen($apellidos) > 100) {
            $errores['apellidos'] = 'Escribe entre 1 y 100 caracteres.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revise los datos del perfil.');
        }

        $this->usuarios->actualizarPerfilPropio(
            (int)$usuario->id(),
            $usuario->rol()->value,
            $dni,
            $nombres,
            $apellidos,
        );
    }
}
