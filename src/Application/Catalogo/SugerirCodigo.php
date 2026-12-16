<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Domain\Catalogo\Policy\GeneradorCodigoSugerido;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;

/**
 * CU-15a: Sugerir un código único ÁREA-TÍTULO-AÑO (RF-48).
 */
final class SugerirCodigo
{
    public function __construct(private readonly MaterialRepositoryInterface $materiales)
    {
    }

    public function ejecutar(string $area, string $titulo, int|string|null $anio): string
    {
        return GeneradorCodigoSugerido::sugerir(
            $area,
            $titulo,
            $anio,
            fn(string $codigo): bool => $this->materiales->buscarPorCodigo($codigo) !== null,
        );
    }
}
