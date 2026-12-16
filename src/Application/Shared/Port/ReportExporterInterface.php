<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface ReportExporterInterface
{
    public function formato(): string;

    public function extension(): string;

    public function contentType(): string;

    /**
     * @param array{titulo: string, periodo: string, columnas: list<string>, filas: list<list<mixed>>} $reporte
     */
    public function exportar(array $reporte, string $nombreHoja, string $generadoPor): string;
}
