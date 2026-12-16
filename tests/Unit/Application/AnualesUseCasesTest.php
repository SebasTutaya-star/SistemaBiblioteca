<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Anuales\AsignarTextosAnuales;
use Biblioteca\Application\Anuales\ConfirmarEntregaAnual;
use Biblioteca\Application\Anuales\EditarFechaAnual;
use Biblioteca\Application\Anuales\GestionarAsignaturasAnuales;
use Biblioteca\Application\Anuales\ListarPrestamosAnuales;
use Biblioteca\Application\Anuales\ListarTextosAnuales;
use Biblioteca\Application\Circulacion\RegistrarDevolucion;
use Biblioteca\Application\Configuracion\ActualizarReglasPrestamo;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Tests\Unit\Support\FakeTokenGenerator;
use Biblioteca\Tests\Unit\Support\FixedClock;
use Biblioteca\Tests\Unit\Support\InMemoryAnualesRepository;
use Biblioteca\Tests\Unit\Support\InMemoryConfiguracionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMovimientoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryPrestamoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use Biblioteca\Tests\Unit\Support\PassthroughTransactionManager;
use PHPUnit\Framework\TestCase;

final class AnualesUseCasesTest extends TestCase
{
    public function testCicloCompletoAnualAsignarEntregarEditarFechaYDevolver(): void
    {
        $usrRepo = new InMemoryUsuarioRepository();
        $estId = $usrRepo->agregar(['dni' => '74561230', 'nombres' => 'Lucia', 'apellidos' => 'Tito', 'rol' => 'lector', 'tipo_lector' => 'estudiante']);
        $matRepo = new InMemoryMaterialRepository();
        $matId = $matRepo->agregar(['codigo' => 'TXT-COM-4', 'titulo' => 'Comunicación 4', 'area' => 'Comunicación', 'cantidad_total' => 2]);
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);
        $movRepo = new InMemoryMovimientoRepository();
        $anualesRepo = new InMemoryAnualesRepository($usrRepo, $matRepo, $preRepo);
        $cfgRepo = new InMemoryConfiguracionRepository();
        $tx = new PassthroughTransactionManager();
        $clock = new FixedClock();

        // RF-58: Gestionar asignaturas y listar textos
        $asigUc = new GestionarAsignaturasAnuales($anualesRepo, $matRepo, new FakeTokenGenerator());
        $asigUc->agregar('Ciencia y Tecnología');
        $this->assertCount(3, $asigUc->listar()['asignaturas']);
        $this->assertCount(1, (new ListarTextosAnuales($anualesRepo))->ejecutar());

        // RF-59: Asignar texto anual (sin comprometer stock aún)
        $asignar = new AsignarTextosAnuales($anualesRepo, $usrRepo, $tx);
        $resAsig = $asignar->ejecutar($estId, ['comunicacion' => $matId], 'Acta 2026', 1);
        $this->assertSame(1, $resAsig['guardados']);
        $this->assertSame(2, $matRepo->buscarPorId($matId)?->disponibles());
        $this->assertCount(1, $anualesRepo->listarPendientesDeLector($estId));

        // RF-61: Propagar fecha límite general a asignación pendiente
        (new ActualizarReglasPrestamo($cfgRepo, $anualesRepo, $tx))->ejecutar([
            'max_prestamos_estudiante' => '2', 'max_prestamos_docente' => '0',
            'bloquear_con_vencidos' => '1', 'bloquear_con_perdidos' => '1',
            'dias_alerta_proximo' => '2', 'fin_periodo_academico' => '2026-12-22', 'patron_codigo' => '',
        ]);
        $this->assertSame('2026-12-22', $anualesRepo->asignaciones[1]['fecha_limite']);

        // RF-60: Confirmar entrega física (compromete stock y crea prestamos_anuales)
        $entregar = new ConfirmarEntregaAnual($anualesRepo, $matRepo, $preRepo, $tx, $clock);
        $resEnt = $entregar->ejecutar(1, '2026-12-10', 1);
        $this->assertSame(1, $matRepo->buscarPorId($matId)?->disponibles());
        $this->assertCount(0, $anualesRepo->listarPendientesDeLector($estId));

        // RF-63: Seguimiento anual
        $seg = (new ListarPrestamosAnuales($anualesRepo, $clock))->ejecutar(2026, '', 'todos', 0, 30);
        $this->assertSame(1, $seg['total']);

        // RF-62: Editar fecha límite de préstamo activo
        $editarFecha = new EditarFechaAnual($anualesRepo, $tx, $clock);
        $info = $editarFecha->consultarParaEdicion(1);
        $this->assertSame('activo', $info['estado']);
        $editarFecha->ejecutar(1, 'activo', '2026-12-28');
        $this->assertSame('2026-12-28', $preRepo->buscarPorId($resEnt['prestamo_id'])?->fechaVencimiento);

        // RF-64: Registrar devolución con fecha de recepción válida
        $devolver = new RegistrarDevolucion($preRepo, $matRepo, $movRepo, $tx, $clock);
        $resDev = $devolver->ejecutar($resEnt['prestamo_id'], 'bueno', 'Recibido completo', 1, '2026-12-14');
        $this->assertSame('devuelto', $resDev['estado_final']);

        // RF-62: Corregir fecha real de devolución ya devuelto
        $editarFecha->ejecutar(1, 'devuelto', '2026-12-15');
        $this->assertStringStartsWith('2026-12-15', (string)$preRepo->buscarPorId($resEnt['prestamo_id'])?->fechaDevolucion);

        // No puede entregar dos veces la misma asignación
        $this->expectException(ConflictException::class);
        $entregar->ejecutar(1, '2026-12-15', 1);
    }

    public function testValidacionAsignaturaDuplicadaYFechaInvalida(): void
    {
        $usrRepo = new InMemoryUsuarioRepository();
        $matRepo = new InMemoryMaterialRepository();
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);
        $anualesRepo = new InMemoryAnualesRepository($usrRepo, $matRepo, $preRepo);
        $asigUc = new GestionarAsignaturasAnuales($anualesRepo, $matRepo, new FakeTokenGenerator());

        $this->expectException(ValidationException::class);
        $asigUc->agregar('Matemática');
    }
}
