<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Configuracion\Repository;

use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;

interface ConfiguracionRepositoryInterface
{
    public function obtener(string $clave, ?string $defecto = null): ?string;

    /** @return array<string, string> */
    public function obtenerTodo(): array;

    public function obtenerReglas(): ReglasPrestamoConfig;

    public function guardar(string $clave, string $valor): void;

    /** @param array<string, string> $pares */
    public function guardarVarios(array $pares): void;
}
