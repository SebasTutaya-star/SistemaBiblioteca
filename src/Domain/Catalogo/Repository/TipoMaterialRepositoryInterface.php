<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Repository;

use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;

interface TipoMaterialRepositoryInterface
{
    public function buscarPorId(int $id): ?TipoMaterial;

    public function existeNombre(string $nombre, int $excluirId = 0): bool;

    /** @return list<TipoMaterial> */
    public function listarActivos(): array;

    /** @return list<TipoMaterial> */
    public function listarTodosConUso(): array;

    public function crear(string $nombre, int $diasPrestamo, bool $hastaFinPeriodo): int;

    public function actualizar(int $id, string $nombre, int $diasPrestamo, bool $hastaFinPeriodo, bool $activo): void;
}
