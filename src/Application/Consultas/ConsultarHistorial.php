<?php
declare(strict_types=1);

namespace Biblioteca\Application\Consultas;

use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * CU-24: Consultar historial general de circulación (RF-17, RF-20, RF-41).
 */
final class ConsultarHistorial
{
    public const ESTADOS = [
        ''         => 'Todos',
        'activo'   => 'Activos',
        'devuelto' => 'Devueltos',
        'perdido'  => 'Perdidos (pendientes)',
        'repuesto' => 'Perdidos repuestos',
    ];

    public function __construct(private readonly ConsultasReadRepositoryInterface $consultas)
    {
    }

    /** @return array{total: int, items: list<array<string, mixed>>, estado: string, desde: string, hasta: string} */
    public function ejecutar(string $texto, string $estado, string $desde, string $hasta, int $offset, int $limite): array
    {
        $estadoValido = isset(self::ESTADOS[$estado]) ? $estado : '';
        $desdeValido = FechaCalendario::esValida($desde) ? $desde : '';
        $hastaValido = FechaCalendario::esValida($hasta) ? $hasta : '';

        $res = $this->consultas->listarHistorialGeneral(
            trim($texto),
            $estadoValido,
            $desdeValido,
            $hastaValido,
            $offset,
            $limite,
        );

        return [
            'total'  => $res['total'],
            'items'  => $res['items'],
            'estado' => $estadoValido,
            'desde'  => $desdeValido,
            'hasta'  => $hastaValido,
        ];
    }
}
