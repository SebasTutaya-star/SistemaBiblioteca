<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Circulacion\Policy\CalculadoraVencimiento;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

/**
 * Búsqueda interactiva de lectores y materiales para circulación (RF-14, RF-15, RF-16).
 */
final class BuscarParaCirculacion
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly TipoMaterialRepositoryInterface $tipos,
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function ejecutar(string $tipo, string $texto): array
    {
        $q = trim($texto);
        if (mb_strlen($q) < 2) {
            return [];
        }

        $reglas = $this->configuracion->obtenerReglas();
        $hoy = $this->clock->hoy();

        if ($tipo === 'estudiante') {
            $out = [];
            foreach ($this->usuarios->buscarEstudiantesActivos($q, 10) as $est) {
                $out[] = [
                    'id'    => $est->id(),
                    'texto' => $est->nombreCompleto() . ' · DNI ' . $est->dni(),
                    'info'  => trim(($est->grado() ?? '') . ' ' . ($est->seccion() ?? '')),
                ];
            }
            return $out;
        }

        if ($tipo === 'lector') {
            $out = [];
            foreach ($this->usuarios->buscarLectoresActivos($q, 10) as $lector) {
                $sit = $this->prestamos->situacionLector((int)$lector->id(), $hoy);
                $max = PoliticaPrestamo::limiteLector($lector, $reglas);
                $gradoTxt = $lector->grado() ? ' · ' . $lector->grado() . ' ' . $lector->seccion() : '';
                $info = $lector->etiquetaPerfil() . $gradoTxt
                    . ' · Activos: ' . $sit->activos . ($max > 0 ? " de $max" : '')
                    . ($sit->vencidos > 0 ? ' · ⚠ ' . $sit->vencidos . ' vencido(s)' : '')
                    . ($sit->perdidos > 0 ? ' · ⚠ ' . $sit->perdidos . ' perdido(s)' : '');

                $out[] = [
                    'id'    => $lector->id(),
                    'texto' => $lector->nombreCompleto() . ' · DNI ' . $lector->dni(),
                    'info'  => $info,
                ];
            }
            return $out;
        }

        if ($tipo === 'material') {
            $out = [];
            foreach ($this->materiales->buscarActivosParaCirculacion($q, 10) as $m) {
                $tipoMat = $m->tipoMaterialId !== null ? $this->tipos->buscarPorId($m->tipoMaterialId) : null;
                $out[] = [
                    'id'          => $m->id,
                    'texto'       => $m->codigo . ' · ' . $m->titulo,
                    'info'        => $m->disponibles() . ' disponible(s) · ' . ($m->tipoNombre ?: 'Tipo no especificado') . ' · Ubicación: ' . ($m->ubicacion ?: '—'),
                    'vence'       => CalculadoraVencimiento::sugerir($tipoMat, $reglas, $hoy),
                    'disponibles' => $m->disponibles(),
                ];
            }
            return $out;
        }

        return [];
    }
}
