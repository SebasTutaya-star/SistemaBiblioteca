<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;

/**
 * CU-31: Listar textos escolares anuales vinculados a las asignaturas configuradas (RF-58).
 */
final class ListarTextosAnuales
{
    public function __construct(private readonly AnualesRepositoryInterface $anuales)
    {
    }

    /** @return list<array<string, mixed>> */
    public function ejecutar(): array
    {
        return $this->anuales->listarTextosAnuales();
    }
}
