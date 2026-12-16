<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface TransactionManagerInterface
{
    /**
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public function ejecutar(callable $operacion): mixed;
}
