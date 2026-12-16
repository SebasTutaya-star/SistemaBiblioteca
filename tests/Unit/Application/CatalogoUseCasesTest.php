<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Catalogo\AplicarCatalogo;
use Biblioteca\Application\Catalogo\BuscarMateriales;
use Biblioteca\Application\Catalogo\CambiarEstadoMaterial;
use Biblioteca\Application\Catalogo\GenerarPlantillaImportacion;
use Biblioteca\Application\Catalogo\GuardarMaterial;
use Biblioteca\Application\Catalogo\PrevisualizarCatalogo;
use Biblioteca\Application\Catalogo\SugerirCodigo;
use Biblioteca\Application\Catalogo\VerificarCodigo;
use Biblioteca\Application\Catalogo\VerMaterial;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Tests\Unit\Support\FakeFotosProvider;
use Biblioteca\Tests\Unit\Support\FakeSpreadsheet;
use Biblioteca\Tests\Unit\Support\FakeTokenGenerator;
use Biblioteca\Tests\Unit\Support\FixedClock;
use Biblioteca\Tests\Unit\Support\InMemoryConfiguracionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryMovimientoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryPrestamoRepository;
use Biblioteca\Tests\Unit\Support\InMemoryTipoMaterialRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use Biblioteca\Tests\Unit\Support\PassthroughTransactionManager;
use PHPUnit\Framework\TestCase;

final class CatalogoUseCasesTest extends TestCase
{
    public function testGuardarVerBuscarYCambiarEstadoMaterial(): void
    {
        $matRepo = new InMemoryMaterialRepository();
        $tiposRepo = new InMemoryTipoMaterialRepository();
        $movRepo = new InMemoryMovimientoRepository();
        $cfgRepo = new InMemoryConfiguracionRepository();
        $usrRepo = new InMemoryUsuarioRepository();
        $preRepo = new InMemoryPrestamoRepository($matRepo, $usrRepo);
        $tx = new PassthroughTransactionManager();
        $clock = new FixedClock();

        $guardar = new GuardarMaterial($matRepo, $tiposRepo, $movRepo, $cfgRepo, $tx, $clock);
        $creado = $guardar->ejecutar(0, [
            'codigo' => 'com-rio-1958', 'titulo' => 'Los ríos profundos', 'autor' => 'Arguedas',
            'editorial' => 'Losada', 'anio' => '1958', 'area' => 'Comunicación', 'nivel' => 'Secundaria',
            'tipo_material_id' => '1', 'cantidad_total' => '4', 'ubicacion' => 'C-01',
        ], 1);
        $this->assertTrue($creado['es_nuevo']);
        $this->assertCount(1, $movRepo->movimientos);

        // Verificar y sugerir código
        $verif = (new VerificarCodigo($matRepo, $cfgRepo))->ejecutar('COM-RIO-1958');
        $this->assertFalse($verif['valido']);
        $sug = (new SugerirCodigo($matRepo))->ejecutar('Comunicación', 'Los ríos profundos', 1958);
        $this->assertSame('COM-RIO-1958-2', $sug);

        // Ver como lector oculta datos administrativos
        $ver = new VerMaterial($matRepo, $preRepo, $movRepo, new FakeFotosProvider());
        $fichaLector = $ver->ejecutar($creado['id'], false);
        $this->assertArrayNotHasKey('ubicacion', $fichaLector['datos']);

        // Cambiar estado: deterioro -> baja -> inactivar -> activar
        $estado = new CambiarEstadoMaterial($matRepo, $movRepo, $tx);
        $estado->ejecutar($creado['id'], 'deterioro', 1, 'Hojas sueltas', 1);
        $estado->ejecutar($creado['id'], 'baja', 1, 'Irreparable', 1);
        $estado->ejecutar($creado['id'], 'inactivar', 0, 'Retirado temporalmente', 1);
        $this->assertSame(3, $matRepo->buscarPorId($creado['id'])?->cantidadTotal);
        $this->assertFalse($matRepo->buscarPorId($creado['id'])?->activo);

        // Lector no puede ver material inactivo
        $this->expectException(NotFoundException::class);
        $ver->ejecutar($creado['id'], false);
    }

    public function testBuscarImportarCatalogoYPlantillas(): void
    {
        $matRepo = new InMemoryMaterialRepository();
        $tiposRepo = new InMemoryTipoMaterialRepository();
        $movRepo = new InMemoryMovimientoRepository();
        $cfgRepo = new InMemoryConfiguracionRepository();
        $sheet = new FakeSpreadsheet();
        $sheet->hoja = [
            1 => ['codigo', 'titulo', 'autor', 'editorial', 'anio', 'area', 'nivel', 'tema', 'descripcion', 'cantidad', 'ubicacion', 'tipo'],
            2 => ['', 'El Principito', 'Saint-Exupéry', 'Salamandra', '1943', 'Comunicación', 'Primaria', 'Fábula', '', '5', 'A-01', 'Lectura corta'],
            3 => ['MAL@COD', 'Inválido', '', '', '', '', '', '', '', '0', '', ''],
        ];

        $prev = new PrevisualizarCatalogo($matRepo, $tiposRepo, $cfgRepo, $sheet, new FakeTokenGenerator(), new FixedClock());
        $resumen = $prev->ejecutar('tmp.xlsx', 'libros.xlsx');
        $this->assertCount(1, $resumen['validas']);
        $this->assertCount(1, $resumen['errores']);
        $this->assertCount(1, $resumen['avisos']);

        $aplicar = new AplicarCatalogo($matRepo, $movRepo, new PassthroughTransactionManager());
        $out = $aplicar->ejecutar($resumen['validas'], 'libros.xlsx', 1);
        $this->assertSame(1, $out['insertados']);

        $busq = (new BuscarMateriales($matRepo))->ejecutar('Principito', 'todos', '', '', true, false, false, 0, 25);
        $this->assertSame(1, $busq['total']);

        // Plantillas XLSX y fallback CSV
        $gen = new GenerarPlantillaImportacion($sheet);
        $this->assertStringEndsWith('.xlsx', $gen->ejecutar('catalogo')['archivo']);
        $sheet->soportaXlsx = false;
        $this->assertStringEndsWith('.csv', $gen->ejecutar('padron')['archivo']);

        $this->expectException(ValidationException::class);
        $gen->ejecutar('desconocido');
    }
}
