<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Infrastructure;

use Biblioteca\Infrastructure\Export\PdfReportExporter;
use Biblioteca\Infrastructure\Export\SpreadsheetService;
use Biblioteca\Infrastructure\Export\XlsxReportExporter;
use Biblioteca\Presentation\Api\OpenApiSpecification;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use PHPUnit\Framework\TestCase;

final class ExportAndPresentationHelpersTest extends TestCase
{
    public function testExportadoresNativosXlsxCsvYPdf(): void
    {
        $spreadsheet = new SpreadsheetService();
        $reporte = [
            'titulo'   => 'Préstamos realizados',
            'periodo'  => 'Del 01/12/2026 al 15/12/2026',
            'columnas' => ['Código', 'Título', 'Cantidad'],
            'filas'    => [['INV-2026-001', 'Los ríos profundos', 3]],
        ];

        $csv = $spreadsheet->generarCsv($reporte['titulo'], $reporte['columnas'], $reporte['filas']);
        $this->assertStringContainsString('INV-2026-001', $csv);

        if ($spreadsheet->soportaXlsx()) {
            $xlsxExp = new XlsxReportExporter($spreadsheet);
            $bin = $xlsxExp->exportar($reporte, 'Préstamos', 'Bibliotecaria');
            $this->assertStringStartsWith('PK', $bin);

            $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_') . '.xlsx';
            file_put_contents($tmp, $bin);
            $leido = $spreadsheet->leerHoja($tmp, 'reporte.xlsx');
            @unlink($tmp);
            $this->assertNotEmpty($leido);
        }

        $pdfExp = new PdfReportExporter();
        $pdf = $pdfExp->exportar($reporte, 'Préstamos', 'Bibliotecaria');
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
    }

    public function testOpenApiSpecificationYHttpObjects(): void
    {
        $spec = OpenApiSpecification::construir('https://biblioteca.iesanjuan.edu.pe');
        $this->assertSame('3.0.3', $spec['openapi']);
        $this->assertArrayHasKey('/v1/prestamos', $spec['paths']);
        $this->assertArrayHasKey('/v1/materiales', $spec['paths']);

        $req = new Request(['q' => '  hola ', 'pag' => '2'], ['campo' => ' val '], [], ['REQUEST_METHOD' => 'POST', 'PATH_INFO' => '/v1/health']);
        $this->assertTrue($req->esPost());
        $this->assertSame('hola', $req->query('q'));
        $this->assertSame('/v1/health', $req->pathInfo());
        $this->assertSame([25, 25, 2], $req->paginacion(25));

        $resp = Response::json(['ok' => true], 201);
        $this->assertSame(201, $resp->status());
        $this->assertSame('{"ok":true}', $resp->body());
    }
}
