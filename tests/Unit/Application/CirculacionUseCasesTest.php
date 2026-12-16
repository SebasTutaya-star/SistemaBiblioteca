<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Circulacion\BuscarParaCirculacion;
use Biblioteca\Application\Circulacion\ListarPrestamos;
use Biblioteca\Application\Circulacion\RegistrarDevolucion;
use Biblioteca\Application\Circulacion\RegistrarPrestamo;
use Biblioteca\Application\Circulacion\RegistrarReposicion;
use Biblioteca\Application\Circulacion\RenovarPrestamo;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Tests\Unit\Support\FixedClock;
use Biblioteca\Tests\Unit\Support\InMemoryConfiguracionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMovimientoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryPrestamoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryRenovacionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryTipoMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use Biblioteca\Tests\Unit\Support\PassthroughTransactionManager;
use PHPUnit\Framework\TestCase;

final class CirculacionUseCasesTest extends TestCase
{
    public function testCicloCompletoPrestamoRenovacionPerdidaYReposicion(): void
    {
        $usrRepo = new InMemoryUsuarioRepository();
        $lectorId = $usrRepo->agregar(['dni' => '74561230', 'nombres' => 'Lucia', 'apellidos' => 'Tito', 'rol' => 'lector', 'tipo_lector' => 'estudiante']);
        $matRepo = new InMemoryMaterialRepository();
        $matId = $matRepo->agregar(['codigo' => 'INV-001', 'titulo' => 'Cien años', 'cantidad_total' => 1]);
        $tiposRepo = new InMemoryTipoMaterialRepository();
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);
        $renRepo = new InMemoryRenovacionRepository();
        $movRepo = new InMemoryMovimientoRepository();
        $cfgRepo = new InMemoryConfiguracionRepository();
        $tx = new PassthroughTransactionManager();
        $clock = new FixedClock();

        $registrar = new RegistrarPrestamo($usrRepo, $matRepo, $tiposRepo, $preRepo, $cfgRepo, $tx, $clock);
        // 1 ejemplar disponible -> requiere confirmación
        $sinConf = $registrar->ejecutar($lectorId, $matId, '2026-12-18', 'Nota', 1, false);
        $this->assertFalse($sinConf['guardado']);
        $this->assertTrue($sinConf['requiere_confirmacion']);

        // Confirmado -> guarda y marca aviso_unico_ejemplar
        $conConf = $registrar->ejecutar($lectorId, $matId, '2026-12-18', 'Nota', 1, true);
        $this->assertTrue($conConf['guardado']);
        $prestamoId = (int)$conConf['prestamo_id'];
        $this->assertSame(0, $matRepo->buscarPorId($matId)?->disponibles());

        // Búsqueda en línea y listado
        $busq = new BuscarParaCirculacion($usrRepo, $matRepo, $tiposRepo, $preRepo, $cfgRepo, $clock);
        $this->assertCount(1, $busq->ejecutar('lector', 'Lucia'));
        $this->assertCount(1, $busq->ejecutar('material', 'Cien'));
        $listado = (new ListarPrestamos($preRepo, $cfgRepo, $clock))->ejecutar('activos', '', 0, 20);
        $this->assertSame(1, $listado['total']);

        // Renovación
        $renovar = new RenovarPrestamo($preRepo, $renRepo, $tx, $clock);
        $renovar->ejecutar($prestamoId, '2026-12-22', 'Trabajo de investigación', 1);
        $this->assertSame('2026-12-22', $preRepo->buscarPorId($prestamoId)?->fechaVencimiento);
        $this->assertCount(1, $renRepo->listarPorPrestamo($prestamoId));

        // Devolución marcada como pérdida
        $devolver = new RegistrarDevolucion($preRepo, $matRepo, $movRepo, $tx, $clock);
        $resPerd = $devolver->ejecutar($prestamoId, 'perdido', 'Extraviado en movilidad', 1);
        $this->assertSame('perdido', $resPerd['estado_final']);
        $this->assertSame(1, $matRepo->buscarPorId($matId)?->cantidadPerdida);

        // Reposición física devuelve disponibilidad
        $reponer = new RegistrarReposicion($preRepo, $matRepo, $movRepo, $tx, $clock);
        $reponer->ejecutar($prestamoId, 'Ejemplar nuevo', 1);
        $this->assertSame('repuesto', $preRepo->buscarPorId($prestamoId)?->estado->value);
        $this->assertSame(0, $matRepo->buscarPorId($matId)?->cantidadPerdida);
        $this->assertSame(1, $matRepo->buscarPorId($matId)?->disponibles());

        // Intentar devolver un préstamo ya cerrado lanza ConflictException
        $this->expectException(ConflictException::class);
        $devolver->ejecutar($prestamoId, 'bueno', '', 1);
    }

    public function testDevolucionDeterioradaIncrementaContador(): void
    {
        $usrRepo = new InMemoryUsuarioRepository();
        $lectorId = $usrRepo->agregar(['rol' => 'lector', 'tipo_lector' => 'estudiante']);
        $matRepo = new InMemoryMaterialRepository();
        $matId = $matRepo->agregar(['cantidad_total' => 2]);
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);
        $movRepo = new InMemoryMovimientoRepository();
        $tx = new PassthroughTransactionManager();
        $clock = new FixedClock();

        $pid = $preRepo->crear($matId, $lectorId, '2026-12-15 09:00:00', '2026-12-18', 1, false, null);
        $res = (new RegistrarDevolucion($preRepo, $matRepo, $movRepo, $tx, $clock))->ejecutar($pid, 'deteriorado', 'Tapa rota', 1);

        $this->assertSame('devuelto', $res['estado_final']);
        $this->assertSame(1, $matRepo->buscarPorId($matId)?->cantidadDeteriorada);
        $this->assertSame(1, $matRepo->buscarPorId($matId)?->disponibles());
    }
}
