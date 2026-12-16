<?php
declare(strict_types=1);

namespace Biblioteca\Application\Configuracion;

use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-28b: Crear o actualizar tipos de material y sus plazos (RF-53).
 */
final class GuardarTipoMaterial
{
    public function __construct(private readonly TipoMaterialRepositoryInterface $tipos)
    {
    }

    public function ejecutar(int $id, string $nombre, int $diasPrestamo, bool $hastaFinPeriodo, bool $activo = true): int
    {
        $nombre = trim($nombre);
        if ($nombre === '' || $diasPrestamo < 0 || $diasPrestamo > 365 || (!$hastaFinPeriodo && $diasPrestamo < 1)) {
            $msg = 'Indique un nombre y un plazo entre 1 y 365 días (o marque «hasta fin del periodo»).';
            throw new ValidationException(['tipo' => $msg], $msg);
        }
        if ($this->tipos->existeNombre($nombre, $id)) {
            $msg = 'Ya existe un tipo con ese nombre.';
            throw new ValidationException(['nombre' => $msg], $msg);
        }

        if ($id > 0) {
            $this->tipos->actualizar($id, $nombre, $diasPrestamo, $hastaFinPeriodo, $activo);
            return $id;
        }
        return $this->tipos->crear($nombre, $diasPrestamo, $hastaFinPeriodo);
    }
}
