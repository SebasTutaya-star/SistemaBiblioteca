<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Repository;

use Biblioteca\Domain\Circulacion\Entity\Renovacion;

interface RenovacionRepositoryInterface
{
    public function registrar(int $prestamoId, string $fechaAnterior, string $fechaNueva, string $justificacion, int $autorizadoPor): void;

    /** @return list<Renovacion> */
    public function listarPorPrestamo(int $prestamoId): array;
}
