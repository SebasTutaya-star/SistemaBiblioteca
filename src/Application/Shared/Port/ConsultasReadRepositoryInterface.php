<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

/**
 * Puerto de lectura (CQRS ligero) para consultas agregadas de panel, alertas, historial y reportes.
 */
interface ConsultasReadRepositoryInterface
{
    public function contarAlertasTotales(int $diasAnticipacion, string $hoy): int;

    /** @return array{vencidos: list<array<string, mixed>>, proximos: list<array<string, mixed>>, pendientes: list<array<string, mixed>>} */
    public function obtenerAlertas(int $diasAnticipacion, string $hoy): array;

    /** @return array{total: int, items: list<array<string, mixed>>} */
    public function listarHistorialGeneral(string $texto, string $estado, string $desde, string $hasta, int $offset, int $limite): array;

    /** @return array{activos: list<array<string, mixed>>, total_historial: int, historial: list<array<string, mixed>>} */
    public function obtenerMisPrestamos(int $lectorId, int $offset, int $limite): array;

    /** @return array<string, mixed> */
    public function obtenerResumenPanelLector(int $lectorId): array;

    /** @return array<string, mixed> */
    public function obtenerResumenPanelPersonal(int $anioActual): array;

    /** @return array{titulo: string, periodo: string, columnas: list<string>, filas: list<list<mixed>>} */
    public function generarDatosReporte(string $tipo, string $desde, string $hasta, int $mes, int $anio, string $hoy, string $ahoraSql): array;
}
