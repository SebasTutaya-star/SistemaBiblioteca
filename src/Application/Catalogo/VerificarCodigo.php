<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Domain\Catalogo\Policy\ValidadorCodigoMaterial;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;

/**
 * CU-15b: Verificar formato y unicidad de un código bibliográfico (RF-48).
 */
final class VerificarCodigo
{
    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly ConfiguracionRepositoryInterface $configuracion,
    ) {
    }

    /** @return array{codigo: string, valido: bool, mensaje: string} */
    public function ejecutar(string $codigo, int $excluirId = 0): array
    {
        $norm = TextoNormalizador::normalizarCodigo($codigo);
        $patron = (string)$this->configuracion->obtener('patron_codigo', '');
        $error = ValidadorCodigoMaterial::validar($norm, $patron);
        $dup = $error === null ? $this->materiales->buscarPorCodigo($norm, $excluirId) : null;

        return [
            'codigo'  => $norm,
            'valido'  => $error === null && $dup === null,
            'mensaje' => $error ?? ($dup !== null
                ? 'Ya existe: «' . $dup['titulo'] . '». Si son más copias, aumente la cantidad de ese registro.'
                : 'Código disponible.'),
        ];
    }
}
