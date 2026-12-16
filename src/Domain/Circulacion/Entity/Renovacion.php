<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Entity;

final class Renovacion
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $prestamoId,
        public readonly string $fechaAnterior,
        public readonly string $fechaNueva,
        public readonly string $justificacion,
        public readonly int $autorizadoPor,
        public readonly ?string $fecha = null,
        public readonly ?string $autorizadoPorNombre = null,
    ) {
    }
}
