<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;

/**
 * CU-22: Listar y filtrar préstamos en curso, vencidos, próximos o perdidos (RF-14, RF-18, RF-39).
 */
final class ListarPrestamos
{
    public const FILTROS = [
        'activos'  => 'Todos los activos',
        'vencidos' => 'Vencidos',
        'proximos' => 'Próximos a vencer',
        'perdidos' => 'Perdidos (reposición pendiente)',
    ];

    public function __construct(
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{total: int, items: list<array<string, mixed>>, filtro: string} */
    public function ejecutar(string $filtro, string $texto, int $offset, int $limite): array
    {
        $filtroValido = isset(self::FILTROS[$filtro]) ? $filtro : 'activos';
        $reglas = $this->configuracion->obtenerReglas();

        $res = $this->prestamos->listarPaginado(
            $filtroValido,
            trim($texto),
            $reglas->diasAlertaProximo,
            $this->clock->hoy(),
            $offset,
            $limite,
        );

        return [
            'total'  => $res['total'],
            'items'  => $res['items'],
            'filtro' => $filtroValido,
        ];
    }
}
