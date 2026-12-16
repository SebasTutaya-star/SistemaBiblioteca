<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\CatalogoFotosProviderInterface;
use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Entity\MovimientoInventario;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;

/**
 * CU-13: Ver ficha bibliográfica del material (RF-12, RF-13, RF-51).
 */
final class VerMaterial
{
    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly CatalogoFotosProviderInterface $fotos,
    ) {
    }

    /**
     * @return array{
     *   material: Material,
     *   datos: array<string, mixed>,
     *   fotos: list<array{src: string, width: int, height: int}>,
     *   activos: list<array<string, mixed>>,
     *   movimientos: list<MovimientoInventario>
     * }
     */
    public function ejecutar(int $id, bool $puedeGestionar): array
    {
        $material = $this->materiales->buscarPorId($id);
        if ($material === null || (!$material->activo && !$puedeGestionar)) {
            throw new NotFoundException('El material no existe o no está disponible.');
        }

        return [
            'material'    => $material,
            'datos'       => $material->aArray($puedeGestionar),
            'fotos'       => $this->fotos->fotosDeMaterial($material->codigo),
            'activos'     => $puedeGestionar ? $this->prestamos->listarActivosYPerdidosPorMaterial($id) : [],
            'movimientos' => $puedeGestionar ? $this->movimientos->listarPorMaterial($id, 30) : [],
        ];
    }
}
