<?php
declare(strict_types=1);

namespace Biblioteca\Application\Consultas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;

/**
 * CU-25: Consultar alertas de préstamos vencidos, próximos a vencer y lectores pendientes (RF-19, RF-39).
 */
final class ConsultarAlertas
{
    public function __construct(
        private readonly ConsultasReadRepositoryInterface $consultas,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{dias: int, vencidos: list<array<string, mixed>>, proximos: list<array<string, mixed>>, pendientes: list<array<string, mixed>>, actualizado: string} */
    public function ejecutar(): array
    {
        $dias = $this->configuracion->obtenerReglas()->diasAlertaProximo;
        $datos = $this->consultas->obtenerAlertas($dias, $this->clock->hoy());

        return [
            'dias'        => $dias,
            'vencidos'    => $datos['vencidos'],
            'proximos'    => $datos['proximos'],
            'pendientes'  => $datos['pendientes'],
            'actualizado' => $this->clock->ahoraSql(),
        ];
    }

    public function contarTotal(): int
    {
        $dias = $this->configuracion->obtenerReglas()->diasAlertaProximo;
        return $this->consultas->contarAlertasTotales($dias, $this->clock->hoy());
    }
}
