<?php
declare(strict_types=1);

namespace Biblioteca\Application\Configuracion;

use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;

final class ConsultarReglasPrestamo
{
    public function __construct(
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly TipoMaterialRepositoryInterface $tipos,
    ) {
    }

    /** @return array{reglas: ReglasPrestamoConfig, tipos: list<TipoMaterial>, mapa: array<string, string>} */
    public function ejecutar(): array
    {
        $reglas = $this->configuracion->obtenerReglas();
        return [
            'reglas' => $reglas,
            'tipos'  => $this->tipos->listarTodosConUso(),
            'mapa'   => $reglas->aMapa(),
        ];
    }
}
