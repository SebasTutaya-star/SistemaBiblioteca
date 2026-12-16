<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Entity;

use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;

final class MovimientoInventario
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $materialId,
        public readonly TipoMovimiento $tipo,
        public readonly int $cantidad,
        public readonly string $observacion,
        public readonly int $usuarioId,
        public readonly ?string $fecha = null,
        public readonly ?string $responsableNombre = null,
    ) {
    }
}
