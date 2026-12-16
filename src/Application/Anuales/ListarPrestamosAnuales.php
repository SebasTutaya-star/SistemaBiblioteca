<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;

/**
 * CU-35: Consultar y filtrar el seguimiento de préstamos anuales y actas históricas (RF-63, RF-66).
 */
final class ListarPrestamosAnuales
{
    public const ESTADOS = [
        'todos'      => 'Todos',
        'pendiente'  => 'Entregas pendientes',
        'completado' => 'Entregas completadas',
        'activo'     => 'Activos',
        'vencido'    => 'Vencidos',
        'devuelto'   => 'Devueltos',
        'perdido'    => 'Perdidos',
        'repuesto'   => 'Repuestos',
    ];

    public function __construct(
        private readonly AnualesRepositoryInterface $anuales,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{total: int, items: list<array<string, mixed>>, estado: string, anio: int} */
    public function ejecutar(int $anio, string $texto, string $estado, int $offset, int $limite): array
    {
        $estadoValido = isset(self::ESTADOS[$estado]) ? $estado : 'todos';
        $anioValido = ($anio >= 1000 && $anio <= 9999) ? $anio : (int)$this->clock->ahora()->format('Y');

        $res = $this->anuales->listarSeguimientoPaginado(
            $anioValido,
            trim($texto),
            $estadoValido,
            $this->clock->hoy(),
            $offset,
            $limite,
        );

        return [
            'total'  => $res['total'],
            'items'  => $res['items'],
            'estado' => $estadoValido,
            'anio'   => $anioValido,
        ];
    }
}
