<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * CU-32: Asignar hasta un texto anual por estudiante activo, año y asignatura (RF-59).
 */
final class AsignarTextosAnuales
{
    public function __construct(
        private readonly AnualesRepositoryInterface $anuales,
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly TransactionManagerInterface $tx,
    ) {
    }

    /**
     * @param array<string, int> $textosPorAsignatura
     * @return array{anio: int, dni: string, guardados: int, advertencias: list<string>}
     */
    public function ejecutar(int $lectorId, array $textosPorAsignatura, string $observacion, int $asignadoPorId): array
    {
        $ids = [];
        foreach ($textosPorAsignatura as $clave => $matId) {
            $idInt = (int)$matId;
            if ($idInt > 0) {
                $ids[(string)$clave] = $idInt;
            }
        }
        $obs = mb_substr(trim($observacion), 0, 255);
        $obsFinal = $obs !== '' ? $obs : null;

        return $this->tx->ejecutar(function () use ($lectorId, $ids, $obsFinal, $asignadoPorId): array {
            $cierre = $this->anuales->obtenerCierreBloqueado();
            if (!FechaCalendario::esValida($cierre)) {
                throw new ValidationException(['cierre' => 'Configure una fecha límite válida en Reglas de préstamo antes de asignar libros.'], 'Configure una fecha límite válida en Reglas de préstamo antes de asignar libros.');
            }
            if ($ids === []) {
                throw new ValidationException(['textos' => 'Seleccione al menos un texto escolar.'], 'Seleccione al menos un texto escolar.');
            }

            $lector = $this->usuarios->buscarPorId($lectorId);
            if ($lector === null || !$lector->estaActivo() || !$lector->esLector() || $lector->esDocente()) {
                throw new ValidationException(['lector_id' => 'Seleccione un estudiante activo del padrón.'], 'Seleccione un estudiante activo del padrón.');
            }

            $asignaturasMapa = [];
            foreach ($this->anuales->listarAsignaturas(true) as $a) {
                $asignaturasMapa[$a['clave']] = $a['nombre'];
            }

            $anio = (int)substr($cierre, 0, 4);
            $guardados = 0;
            $advertencias = [];

            foreach ($ids as $clave => $materialId) {
                $ok = $this->anuales->asignarTextoAnual($lectorId, $anio, $clave, $materialId, $cierre, $obsFinal, $asignadoPorId);
                if ($ok) {
                    $guardados++;
                } else {
                    $nombreAsig = $asignaturasMapa[$clave] ?? 'Asignatura';
                    $advertencias[] = $nombreAsig . ': revise si el texto sigue habilitado o ya está asignado para este año.';
                }
            }

            return [
                'anio'         => $anio,
                'dni'          => $lector->dni(),
                'guardados'    => $guardados,
                'advertencias' => $advertencias,
            ];
        });
    }
}
