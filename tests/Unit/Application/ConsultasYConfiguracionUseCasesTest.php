<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Configuracion\ActualizarReglasPrestamo;
use Biblioteca\Application\Configuracion\ConsultarReglasPrestamo;
use Biblioteca\Application\Configuracion\GuardarTipoMaterial;
use Biblioteca\Application\Consultas\ConsultarAlertas;
use Biblioteca\Application\Consultas\ConsultarHistorial;
use Biblioteca\Application\Consultas\ConsultarMisPrestamos;
use Biblioteca\Application\Consultas\GenerarReporte;
use Biblioteca\Application\Consultas\ObtenerPanel;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Tests\Unit\Support\FakeReportExporter;
use Biblioteca\Tests\Unit\Support\FixedClock;
use Biblioteca\Tests\Unit\Support\InMemoryConfiguracionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryConsultasReadRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryPrestamoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryTipoMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use PHPUnit\Framework\TestCase;

final class ConsultasYConfiguracionUseCasesTest extends TestCase
{
    public function testConsultasAlertasHistorialMisPrestamosReportesYPanel(): void
    {
        $consultas = new InMemoryConsultasReadRepository();
        $cfg = new InMemoryConfiguracionRepository();
        $clock = new FixedClock();
        $usrRepo = new InMemoryUsuarioRepository();
        $matRepo = new InMemoryMaterialRepository();
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);

        $lectorId = $usrRepo->agregar(['rol' => 'lector', 'tipo_lector' => 'estudiante']);
        $biblioId = $usrRepo->agregar(['rol' => 'bibliotecaria']);
        $adminId = $usrRepo->agregar(['rol' => 'admin']);

        $alertas = new ConsultarAlertas($consultas, $cfg, $clock);
        $this->assertSame(3, $alertas->contarTotal());
        $this->assertSame(2, $alertas->ejecutar()['dias']);

        $hist = (new ConsultarHistorial($consultas))->ejecutar('q', 'devuelto', '2026-12-01', '2026-12-15', 0, 40);
        $this->assertSame(1, $hist['total']);

        $mis = (new ConsultarMisPrestamos($consultas, $cfg))->ejecutar($usrRepo->buscarPorId($lectorId), 0, 20);
        $this->assertSame(2, $mis['limite']);
        $this->assertSame(1, $mis['activos_en_curso']);

        $panel = new ObtenerPanel($consultas, $preRepo, $usrRepo, $cfg, $clock);
        $this->assertSame('lector', $panel->ejecutar($usrRepo->buscarPorId($lectorId))['modo']);
        $this->assertSame('personal', $panel->ejecutar($usrRepo->buscarPorId($biblioId))['modo']);
        $this->assertSame('admin', $panel->ejecutar($usrRepo->buscarPorId($adminId))['modo']);

        $gen = new GenerarReporte($consultas, $clock, [
            new FakeReportExporter('xlsx', 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            new FakeReportExporter('pdf', 'pdf', 'application/pdf'),
        ]);
        $rep = $gen->ejecutar('prestamos', '2026-12-15', '2026-12-01', 12, 2026);
        // Rango invertido se normaliza automáticamente
        $this->assertSame('2026-12-01', $rep['desde']);
        $this->assertSame('2026-12-15', $rep['hasta']);

        $exp = $gen->exportar('pdf', 'prestamos', $rep['reporte'], 'Bibliotecaria');
        $this->assertStringEndsWith('.pdf', $exp['archivo']);
        $this->assertStringContainsString('PDF:', $exp['contenido']);
    }

    public function testConfiguracionReglasYTiposMaterial(): void
    {
        $cfg = new InMemoryConfiguracionRepository();
        $tipos = new InMemoryTipoMaterialRepository();

        $actualizar = new ActualizarReglasPrestamo($cfg);
        $actualizar->ejecutar([
            'max_prestamos_estudiante' => '3',
            'max_prestamos_docente'    => '5',
            'bloquear_con_vencidos'    => '1',
            'bloquear_con_perdidos'    => '0',
            'dias_alerta_proximo'      => '3',
            'fin_periodo_academico'    => '2026-12-22',
            'patron_codigo'            => '^INV-\d+$',
        ]);
        $this->assertSame(3, $cfg->obtenerReglas()->maxPrestamosEstudiante);
        $this->assertFalse($cfg->obtenerReglas()->bloquearConPerdidos);

        $guardarTipo = new GuardarTipoMaterial($tipos);
        $nuevoId = $guardarTipo->ejecutar(0, 'Revista escolar', 4, false, true);
        $this->assertGreaterThan(0, $nuevoId);
        $guardarTipo->ejecutar($nuevoId, 'Revista educativa', 6, false, true);
        $this->assertSame('Revista educativa', $tipos->buscarPorId($nuevoId)?->nombre);

        $consulta = (new ConsultarReglasPrestamo($cfg, $tipos))->ejecutar();
        $this->assertCount(3, $consulta['tipos']);

        $this->expectException(ValidationException::class);
        $guardarTipo->ejecutar(0, 'Revista educativa', 3, false, true);
    }
}
