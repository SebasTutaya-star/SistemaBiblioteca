<?php
declare(strict_types=1);

namespace Biblioteca\Application\Consultas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Application\Shared\Port\ReportExporterInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * CU-26: Generar y exportar reportes de gestión bibliotecaria (RF-57).
 */
final class GenerarReporte
{
    public const TIPOS = [
        'prestamos'    => 'Préstamos realizados',
        'devoluciones' => 'Devoluciones registradas',
        'pendientes'   => 'Materiales pendientes de devolución',
        'deudores'     => 'Lectores deudores',
        'mensual'      => 'Resumen mensual',
        'anual'        => 'Resumen anual por meses',
    ];

    public const MESES = [
        1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    /** @var array<string, ReportExporterInterface> */
    private array $exportadores = [];

    /** @param list<ReportExporterInterface> $exportadores */
    public function __construct(
        private readonly ConsultasReadRepositoryInterface $consultas,
        private readonly ClockInterface $clock,
        array $exportadores = [],
    ) {
        foreach ($exportadores as $exp) {
            $this->exportadores[$exp->formato()] = $exp;
        }
    }

    /**
     * @return array{
     *   tipo: string, desde: string, hasta: string, mes: int, anio: int,
     *   reporte: array{titulo: string, periodo: string, columnas: list<string>, filas: list<list<mixed>>}
     * }
     */
    public function ejecutar(string $tipo, string $desde, string $hasta, int $mes, int $anio): array
    {
        if (!isset(self::TIPOS[$tipo])) {
            $tipo = 'prestamos';
        }
        $ahora = $this->clock->ahora();
        if (!FechaCalendario::esValida($desde)) {
            $desde = $ahora->format('Y-m-01');
        }
        if (!FechaCalendario::esValida($hasta)) {
            $hasta = $ahora->format('Y-m-d');
        }
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        if ($mes < 1 || $mes > 12) {
            $mes = (int)$ahora->format('n');
        }
        if ($anio < 2020 || $anio > 2100) {
            $anio = (int)$ahora->format('Y');
        }

        $reporte = $this->consultas->generarDatosReporte(
            $tipo,
            $desde,
            $hasta,
            $mes,
            $anio,
            $this->clock->hoy(),
            $this->clock->ahoraSql(),
        );

        return compact('tipo', 'desde', 'hasta', 'mes', 'anio', 'reporte');
    }

    /**
     * @param array{titulo: string, periodo: string, columnas: list<string>, filas: list<list<mixed>>} $reporte
     * @return array{contenido: string, archivo: string, content_type: string}
     */
    public function exportar(string $formato, string $tipo, array $reporte, string $generadoPor): array
    {
        if (!isset($this->exportadores[$formato])) {
            throw new ValidationException(['formato' => 'Formato de exportación no soportado.']);
        }
        $exp = $this->exportadores[$formato];
        $base = 'reporte_' . $tipo . '_' . $this->clock->ahora()->format('Ymd_His');

        return [
            'contenido'    => $exp->exportar($reporte, self::TIPOS[$tipo] ?? 'Reporte', $generadoPor),
            'archivo'      => $base . '.' . $exp->extension(),
            'content_type' => $exp->contentType(),
        ];
    }
}
