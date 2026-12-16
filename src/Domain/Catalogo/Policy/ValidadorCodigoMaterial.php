<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Policy;

/**
 * Validación de formato y patrón configurable de códigos bibliográficos (RF-48, RF-53).
 */
final class ValidadorCodigoMaterial
{
    public static function validar(string $codigo, string $patronPersonalizado = ''): ?string
    {
        if ($codigo === '') {
            return 'El código es obligatorio.';
        }
        if (mb_strlen($codigo) > 40) {
            return 'El código no debe superar 40 caracteres.';
        }
        if (!preg_match('/^[A-Z0-9ÁÉÍÓÚÑ][A-Z0-9ÁÉÍÓÚÑ .\-\/_]*$/u', $codigo)) {
            return 'El código solo puede contener letras, números, espacios, guiones (-), puntos, barras (/) o guion bajo.';
        }
        $patron = trim($patronPersonalizado);
        if ($patron !== '' && @preg_match('/' . str_replace('/', '\/', $patron) . '/u', $codigo) !== 1) {
            return 'El código no sigue el esquema definido por la biblioteca (' . $patron . ').';
        }
        return null;
    }

    public static function esPatronRegexValido(string $patron): bool
    {
        if (trim($patron) === '') {
            return true;
        }
        return @preg_match('/' . str_replace('/', '\/', $patron) . '/u', '') !== false;
    }
}
