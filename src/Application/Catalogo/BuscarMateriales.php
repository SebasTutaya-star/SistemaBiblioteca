<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;

/**
 * CU-12: Buscar y filtrar materiales en el catálogo (RF-12, RF-13).
 */
final class BuscarMateriales
{
    public const CAMPOS_PERMITIDOS = [
        'todos'  => 'Todos los campos',
        'titulo' => 'Título',
        'autor'  => 'Autor',
        'tema'   => 'Tema',
        'area'   => 'Área',
        'nivel'  => 'Nivel / grado',
        'codigo' => 'Código',
    ];

    public function __construct(private readonly MaterialRepositoryInterface $materiales)
    {
    }

    /** @return array{total: int, items: list<Material>, campo: string, areas: list<string>, niveles: list<string>} */
    public function ejecutar(
        string $texto,
        string $campo,
        string $area,
        string $nivel,
        bool $soloDisponibles,
        bool $incluirInactivos,
        bool $puedeGestionar,
        int $offset,
        int $limite,
    ): array {
        $campoValido = isset(self::CAMPOS_PERMITIDOS[$campo]) ? $campo : 'todos';
        $inactivos = $puedeGestionar && $incluirInactivos;

        $res = $this->materiales->buscarPaginado(
            trim($texto),
            $campoValido,
            trim($area),
            trim($nivel),
            $soloDisponibles,
            $inactivos,
            $offset,
            $limite,
        );

        return [
            'total'   => $res['total'],
            'items'   => $res['items'],
            'campo'   => $campoValido,
            'areas'   => $this->materiales->valoresDistintos('area'),
            'niveles' => $this->materiales->valoresDistintos('nivel'),
        ];
    }
}
