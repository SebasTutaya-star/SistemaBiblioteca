<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;

final class ListarUsuarios
{
    public function __construct(private readonly UsuarioRepositoryInterface $usuarios)
    {
    }

    /** @return array{total: int, items: list<Usuario>, rol: string, estado: string} */
    public function ejecutar(string $texto, string $rol, string $estado, int $offset, int $limite): array
    {
        $rolLimpio = PoliticaPermisos::rolValido($rol) ? $rol : '';
        $estadoLimpio = ($estado === '1' || $estado === '0') ? $estado : '';

        $res = $this->usuarios->listarPaginado(trim($texto), $rolLimpio, $estadoLimpio, $offset, $limite);
        return [
            'total'  => $res['total'],
            'items'  => $res['items'],
            'rol'    => $rolLimpio,
            'estado' => $estadoLimpio,
        ];
    }
}
