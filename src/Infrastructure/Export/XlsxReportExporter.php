<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Export;

use Biblioteca\Application\Shared\Port\ReportExporterInterface;
use Biblioteca\Application\Shared\Port\SpreadsheetWriterInterface;

/**
 * Estrategia de exportación a Excel (.xlsx) con respaldo automático a CSV si falta ZipArchive (RF-57).
 */
final class XlsxReportExporter implements ReportExporterInterface
{
    public function __construct(private readonly SpreadsheetWriterInterface $writer)
    {
    }

    public function formato(): string
    {
        return 'xlsx';
    }

    public function extension(): string
    {
        return $this->writer->soportaXlsx() ? 'xlsx' : 'csv';
    }

    public function contentType(): string
    {
        return $this->writer->soportaXlsx()
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=utf-8';
    }

    public function exportar(array $reporte, string $nombreHoja, string $generadoPor): string
    {
        $tituloCompleto = $reporte['titulo'] . ' — ' . $reporte['periodo'];
        if ($this->writer->soportaXlsx()) {
            return $this->writer->generarXlsx($tituloCompleto, $reporte['columnas'], $reporte['filas'], $nombreHoja);
        }
        return $this->writer->generarCsv($tituloCompleto, $reporte['columnas'], $reporte['filas']);
    }
}
