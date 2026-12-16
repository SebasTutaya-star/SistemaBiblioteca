<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface CatalogoFotosProviderInterface
{
    /** @return list<array{src: string, width: int, height: int}> */
    public function fotosDeMaterial(string $codigo): array;
}
