<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;

/**
 * CU-11: Consultar roles, permisos y conteo de cuentas activas por rol (RF-02, RF-07).
 */
final class ConsultarMatrizPermisos
{
    public function __construct(private readonly UsuarioRepositoryInterface $usuarios)
    {
    }

    /** @return array{roles: array<string, string>, permisos: array<string, array{0: list<string>, 1: string, 2: string}>, conteo: array<string, int>} */
    public function ejecutar(): array
    {
        return [
            'roles'    => PoliticaPermisos::ROLES,
            'permisos' => PoliticaPermisos::matriz(),
            'conteo'   => $this->usuarios->contarActivosPorRol(),
        ];
    }
}
