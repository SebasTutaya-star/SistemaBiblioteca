<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface SpreadsheetWriterInterface
{
    public function soportaXlsx(): bool;

    /**
     * @param list<string> $columnas
     * @param list<list<mixed>> $filas
     */
    public function generarXlsx(string $titulo, array $columnas, array $filas, string $hoja = 'Reporte'): string;

    /**
     * @param list<string> $columnas
     * @param list<list<mixed>> $filas
     */
    public function generarCsv(string $titulo, array $columnas, array $filas): string;
}
