<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Application\Shared\Port\TransactionManagerInterface;

final class PdoTransactionManager implements TransactionManagerInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function ejecutar(callable $operacion): mixed
    {
        $propia = !$this->pdo->inTransaction();
        if ($propia) {
            $this->pdo->beginTransaction();
        }
        try {
            $resultado = $operacion();
            if ($propia && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
            return $resultado;
        } catch (\Throwable $e) {
            if ($propia && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
