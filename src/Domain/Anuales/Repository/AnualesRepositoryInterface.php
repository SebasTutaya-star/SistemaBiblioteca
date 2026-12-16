<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Anuales\Repository;

interface AnualesRepositoryInterface
{
    /** @return list<array{clave: string, nombre: string, activo: int}> */
    public function listarAsignaturas(bool $soloActivas = false): array;

    public function agregarAsignatura(string $clave, string $nombre): bool;

    public function cambiarEstadoAsignatura(string $clave, bool $activo): void;

    /** @return list<array<string, mixed>> */
    public function listarTextosAnuales(): array;

    /** @return list<array<string, mixed>> */
    public function listarTextosPorArea(string $area): array;

    public function obtenerCierreBloqueado(): string;

    public function asignarTextoAnual(
        int $lectorId,
        int $anio,
        string $claveAsignatura,
        int $materialId,
        string $fechaLimite,
        ?string $observacion,
        int $asignadoPor,
    ): bool;

    /** @return array<string, mixed>|null */
    public function buscarAsignacionDetalle(int $id, bool $forUpdate = false): ?array;

    public function existePrestamoAnual(int $lectorId, int $anio, string $asignatura): bool;

    public function registrarPrestamoAnual(
        int $prestamoId,
        int $lectorId,
        int $anio,
        string $asignatura,
        string $dni,
        string $nombres,
        string $apellidos,
        ?string $grado,
        ?string $seccion,
    ): void;

    /** @return array<string, mixed>|null */
    public function buscarPrestamoDeAsignacion(int $lectorId, int $anio, string $asignatura, bool $forUpdate = false): ?array;

    public function actualizarFechaLimiteAsignacion(int $asignacionId, string $fecha, ?int $prestamoId): void;

    public function actualizarFechaDevolucionReal(int $prestamoId, string $fecha): void;

    public function propagarFechaLimiteGeneral(string $fechaLimite, int $anio): void;

    /** @return array{total: int, items: list<array<string, mixed>>} */
    public function listarSeguimientoPaginado(int $anio, string $texto, string $estado, string $hoy, int $offset, int $limite): array;

    /** @return list<array<string, mixed>> */
    public function listarPendientesDeLector(int $lectorId): array;
}
