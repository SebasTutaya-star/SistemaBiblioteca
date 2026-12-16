<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-30: Gestionar asignaturas anuales y su estado activo/inactivo (RF-58).
 */
final class GestionarAsignaturasAnuales
{
    public function __construct(
        private readonly AnualesRepositoryInterface $anuales,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly TokenGeneratorInterface $tokens,
    ) {
    }

    /** @return array{asignaturas: list<array{clave: string, nombre: string, activo: int}>, areas: list<string>} */
    public function listar(): array
    {
        return [
            'asignaturas' => $this->anuales->listarAsignaturas(false),
            'areas'       => $this->materiales->valoresDistintos('area'),
        ];
    }

    public function agregar(string $nombre): void
    {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '' || mb_strlen($nombreLimpio) > 80) {
            throw new ValidationException(['nombre' => 'Escriba un nombre de asignatura de hasta 80 caracteres.'], 'Escriba un nombre de asignatura de hasta 80 caracteres.');
        }

        $clave = $this->tokens->generarHex(12);
        if (!$this->anuales->agregarAsignatura($clave, $nombreLimpio)) {
            $msg = 'Ya existe esa asignatura. Si está inactiva, puede reactivarla.';
            throw new ValidationException(['nombre' => $msg], $msg);
        }
    }

    public function cambiarEstado(string $clave, string $accion): void
    {
        if (!in_array($accion, ['activar', 'inactivar'], true)) {
            throw new ValidationException(['accion' => 'Acción inválida.'], 'Acción inválida.');
        }
        $this->anuales->cambiarEstadoAsignatura(trim($clave), $accion === 'activar');
    }
}
