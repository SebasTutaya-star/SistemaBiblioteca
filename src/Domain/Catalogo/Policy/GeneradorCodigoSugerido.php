<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Policy;

use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;

/**
 * Genera códigos sugeridos con el esquema ÁREA-TÍTULO-AÑO (RF-48).
 */
final class GeneradorCodigoSugerido
{
    /** @param callable(string): bool $existeCodigo */
    public static function sugerir(string $area, string $titulo, int|string|null $anio, callable $existeCodigo): string
    {
        $anioInt = ($anio !== null && $anio !== '' && (int)$anio > 0) ? (int)$anio : 0;
        $base = TextoNormalizador::abreviar($area !== '' ? $area : 'GEN')
            . '-' . TextoNormalizador::abreviar($titulo)
            . ($anioInt > 0 ? '-' . $anioInt : '');

        $codigo = $base;
        $n = 2;
        while ($existeCodigo($codigo)) {
            $codigo = $base . '-' . $n++;
        }
        return $codigo;
    }
}
