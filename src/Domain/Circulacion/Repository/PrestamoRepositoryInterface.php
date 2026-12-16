<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Repository;

use Biblioteca\Domain\Circulacion\Entity\Prestamo;
use Biblioteca\Domain\Circulacion\ValueObject\SituacionLector;

interface PrestamoRepositoryInterface
{
    public function buscarPorId(int $id): ?Prestamo;

    /** @return array<string, mixed>|null */
    public function buscarDetallePorId(int $id): ?array;

    public function bloquearEstadoParaActualizacion(int $id): ?string;

    public function situacionLector(int $lectorId, string $hoy): SituacionLector;

    public function lectorTieneMaterialActivo(int $lectorId, int $materialId): bool;

    public function crear(
        int $materialId,
        int $lectorId,
        string $fechaPrestamoSql,
        string $fechaVencimiento,
        int $registradoPor,
        bool $avisoUnicoEjemplar,
        ?string $observacion,
    ): int;

    public function marcarPerdido(int $id, string $fechaDevolucionSql, int $recibidoPor, ?string $observacion): void;

    public function marcarDevuelto(int $id, string $fechaDevolucionSql, int $recibidoPor, string $condicion, ?string $observacion): void;

    public function actualizarVencimientoPorRenovacion(int $id, string $fechaNueva): void;

    public function marcarRepuesto(int $id, string $fechaReposicionSql, int $reposicionPor): void;

    /** @return array{total: int, items: list<array<string, mixed>>} */
    public function listarPaginado(string $filtro, string $texto, int $diasAlerta, string $hoy, int $offset, int $limite): array;

    /** @return list<array<string, mixed>> */
    public function listarActivosYPerdidosPorMaterial(int $materialId): array;
}
