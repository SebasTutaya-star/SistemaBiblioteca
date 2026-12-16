<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Repository;

use Biblioteca\Domain\Catalogo\Entity\Material;

interface MaterialRepositoryInterface
{
    public function buscarPorId(int $id): ?Material;

    public function bloquearParaActualizacion(int $id): ?Material;

    /** @return array{id: int, titulo: string}|null */
    public function buscarPorCodigo(string $codigo, int $excluirId = 0): ?array;

    /** @return array{id: int, codigo: string, titulo: string}|null */
    public function buscarEquivalente(string $titulo, ?string $autor, ?string $editorial, ?int $anio): ?array;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, int $creadoPor): int;

    /** @param array<string, mixed> $datos */
    public function actualizar(int $id, array $datos): void;

    public function cambiarActivo(int $id, bool $activo): void;

    public function ajustarContadores(int $id, int $deltaTotal, int $deltaDeteriorada, int $deltaPerdida): void;

    public function incrementarDeteriorada(int $id, int $cantidad = 1): void;

    public function incrementarPerdida(int $id, int $cantidad = 1): void;

    public function decrementarPerdida(int $id, int $cantidad = 1): void;

    /**
     * @return array{total: int, items: list<Material>}
     */
    public function buscarPaginado(
        string $texto,
        string $campo,
        string $area,
        string $nivel,
        bool $soloDisponibles,
        bool $incluirInactivos,
        int $offset,
        int $limite,
    ): array;

    /** @return list<Material> */
    public function buscarActivosParaCirculacion(string $texto, int $limite = 10): array;

    /** @return list<string> */
    public function valoresDistintos(string $campo): array;
}
