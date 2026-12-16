<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Policy;

/**
 * Política de seguridad de contraseñas (RF-04, RF-43).
 */
final class PoliticaContrasena
{
    public const LONGITUD_MINIMA = 8;

    public static function validar(string $nueva, string $confirmacion, ?string $dniUsuario = null): ?string
    {
        if (mb_strlen($nueva) < self::LONGITUD_MINIMA) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (!preg_match('/[A-Za-zÁÉÍÓÚáéíóúÑñ]/u', $nueva) || !preg_match('/\d/', $nueva)) {
            return 'La contraseña debe combinar letras y números.';
        }
        if ($dniUsuario !== null && $dniUsuario !== '' && $nueva === $dniUsuario) {
            return 'La nueva contraseña no puede ser su DNI.';
        }
        if ($nueva !== $confirmacion) {
            return 'La confirmación no coincide con la nueva contraseña.';
        }
        return null;
    }
}
