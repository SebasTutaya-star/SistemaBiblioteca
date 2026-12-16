<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface SpreadsheetReaderInterface
{
    /** @return array<int, list<string>> */
    public function leerHoja(string $ruta, string $nombreOriginal): array;
}
