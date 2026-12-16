<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Administracion\AplicarPadron;
use Biblioteca\Application\Administracion\CambiarEstadoUsuario;
use Biblioteca\Application\Administracion\ConsultarMatrizPermisos;
use Biblioteca\Application\Administracion\GuardarUsuario;
use Biblioteca\Application\Administracion\ListarUsuarios;
use Biblioteca\Application\Administracion\PrevisualizarPadron;
use Biblioteca\Application\Administracion\RestablecerClaveUsuario;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Tests\Unit\Support\FakePasswordHasher;
use Biblioteca\Tests\Unit\Support\FakeSpreadsheet;
use Biblioteca\Tests\Unit\Support\FakeTokenGenerator;
use Biblioteca\Tests\Unit\Support\InMemoryConfiguracionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use Biblioteca\Tests\Unit\Support\PassthroughTransactionManager;
use PHPUnit\Framework\TestCase;

final class AdministracionUseCasesTest extends TestCase
{
    public function testGuardarCambiarEstadoRestablecerYListarUsuarios(): void
    {
        $repo = new InMemoryUsuarioRepository();
        $adminId = $repo->agregar(['dni' => '00000000', 'correo' => 'admin@iesanjuan.edu.pe', 'rol' => 'admin']);
        $config = new InMemoryConfiguracionRepository();
        $hasher = new FakePasswordHasher();

        $guardar = new GuardarUsuario($repo, $config, $hasher);
        $nuevo = $guardar->ejecutar(0, [
            'dni' => '74561231', 'nombres' => 'Mateo', 'apellidos' => 'Quispe',
            'correo' => 'mateo@iesanjuan.edu.pe', 'rol' => 'lector', 'tipo_lector' => 'estudiante',
            'grado' => '5to', 'seccion' => 'B',
        ], $adminId);
        $this->assertTrue($nuevo['es_nuevo']);
        $this->assertSame('hash:74561231', $repo->filas[$nuevo['id']]['clave_hash']);

        // Editar
        $edit = $guardar->ejecutar($nuevo['id'], [
            'dni' => '74561231', 'nombres' => 'Mateo', 'apellidos' => 'Quispe Ruiz',
            'correo' => 'mateo@iesanjuan.edu.pe', 'rol' => 'lector', 'tipo_lector' => 'docente',
            'grado' => '5to', 'seccion' => 'B',
        ], $adminId);
        $this->assertFalse($edit['es_nuevo']);
        $this->assertNull($repo->filas[$nuevo['id']]['grado']);

        // Cambiar estado
        $cambiar = new CambiarEstadoUsuario($repo);
        $resEst = $cambiar->ejecutar($nuevo['id'], $adminId);
        $this->assertFalse($resEst['nuevo_activo']);

        // Restablecer clave a DNI
        (new RestablecerClaveUsuario($repo, $hasher))->ejecutar($nuevo['id']);
        $this->assertSame(1, $repo->filas[$nuevo['id']]['debe_cambiar_clave']);

        // Listar y matriz
        $lista = (new ListarUsuarios($repo))->ejecutar('', 'lector', '0', 0, 20);
        $this->assertSame(1, $lista['total']);

        $matriz = (new ConsultarMatrizPermisos($repo))->ejecutar();
        $this->assertSame(1, $matriz['conteo']['admin']);

        // No puede desactivarse a sí mismo
        $this->expectException(ConflictException::class);
        $cambiar->ejecutar($adminId, $adminId);
    }

    public function testPrevisualizarYAplicarPadronAnual(): void
    {
        $repo = new InMemoryUsuarioRepository();
        $repo->agregar(['dni' => '70000001', 'correo' => 'bib@s.pe', 'rol' => 'bibliotecaria']);
        $repo->agregar(['dni' => '04561230', 'correo' => 'antiguo@s.pe', 'rol' => 'lector', 'tipo_lector' => 'estudiante']);
        $repo->agregar(['dni' => '79999999', 'correo' => 'egresado@s.pe', 'rol' => 'lector', 'tipo_lector' => 'estudiante']);

        $sheet = new FakeSpreadsheet();
        $sheet->hoja = [
            1 => ['DNI', 'Nombres', 'Apellidos', 'Correo institucional', 'Tipo de lector', 'Grado', 'Sección'],
            2 => ['4561230', 'Lucia', 'Pariona', 'antiguo@s.pe', 'estudiante', '5to', 'A'],
            3 => ['74112233', 'Jorge', 'Gamboa', 'jorge@s.pe', 'docente', '1ro', 'A'],
            4 => ['70000001', 'Personal', 'Choque', 'nuevo@s.pe', 'estudiante', '1ro', 'A'],
        ];

        $prev = new PrevisualizarPadron($repo, $sheet, new FakeTokenGenerator());
        $resumen = $prev->ejecutar('tmp.xlsx', 'padron.xlsx', '2027', true);

        $this->assertCount(2, $resumen['validas']);
        $this->assertCount(1, $resumen['errores']); // Fila 4 es personal
        $this->assertSame(1, $resumen['porDesactivar']);

        $config = new InMemoryConfiguracionRepository();
        $aplicar = new AplicarPadron($repo, $config, new FakePasswordHasher(), new PassthroughTransactionManager());
        $out = $aplicar->ejecutar($resumen['validas'], '2027', true);

        $this->assertSame(1, $out['nuevos']);
        $this->assertSame(1, $out['actualizados']);
        $this->assertSame(1, $out['desactivados']);
        $this->assertSame('2027', $config->obtener('periodo_actual'));

        $this->expectException(ValidationException::class);
        $prev->ejecutar('tmp.xlsx', 'padron.xlsx', 'INVALIDO', false);
    }
}
