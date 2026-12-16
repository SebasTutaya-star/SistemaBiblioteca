<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Repository;

use Biblioteca\Domain\Catalogo\Entity\MovimientoInventario;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;

interface MovimientoInventarioRepositoryInterface
{
    public function registrar(int $materialId, TipoMovimiento $tipo, int $cantidad, string $observacion, int $usuarioId): void;

    /** @return list<MovimientoInventario> */
    public function listarPorMaterial(int $materialId, int $limite = 30): array;
}
