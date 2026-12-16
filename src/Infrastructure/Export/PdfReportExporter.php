<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Export;

use Biblioteca\Application\Shared\Port\ReportExporterInterface;

/**
 * Estrategia de exportación a PDF (RF-57).
 */
final class PdfReportExporter implements ReportExporterInterface
{
    public function formato(): string
    {
        return 'pdf';
    }

    public function extension(): string
    {
        return 'pdf';
    }

    public function contentType(): string
    {
        return 'application/pdf';
    }

    public function exportar(array $reporte, string $nombreHoja, string $generadoPor): string
    {
        $pdf = new PdfTableDocument(
            $reporte['titulo'],
            $reporte['periodo'] . ' · Generado por ' . $generadoPor,
            count($reporte['columnas']) > 3,
        );
        $pdf->tabla($reporte['columnas'], $reporte['filas']);
        return $pdf->salida();
    }
}
