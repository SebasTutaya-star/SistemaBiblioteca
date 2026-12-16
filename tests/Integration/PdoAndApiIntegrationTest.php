<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Integration;

use Biblioteca\Bootstrap\Container;
use Biblioteca\Presentation\Http\Request;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/container.php';

/**
 * Pruebas de integración reales contra MariaDB (biblioteca_ui_test en 127.0.0.1:3307),
 * verificando Container, repositorios PDO, transacciones, WebRouter y ApiRouter v1.
 */
final class PdoAndApiIntegrationTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        try {
            $this->container = new Container($root, $root . '/public_html');
        } catch (\Throwable $e) {
            $this->markTestSkipped('MariaDB local no disponible para pruebas de integración: ' . $e->getMessage());
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testApiHealthYOpenApiJsonResponden200(): void
    {
        $resHealth = $this->container->apiRouter->despachar(new Request([], [], [], [
            'REQUEST_METHOD' => 'GET',
            'PATH_INFO'      => '/v1/health',
        ]));
        $this->assertSame(200, $resHealth->status());
        $data = json_decode($resHealth->body(), true);
        $this->assertSame('ok', $data['estado']);
        $this->assertSame('conectada', $data['bd']);

        $resSpec = $this->container->apiRouter->despachar(new Request([], [], [], [
            'REQUEST_METHOD' => 'GET',
            'PATH_INFO'      => '/v1/openapi.json',
        ]));
        $this->assertSame(200, $resSpec->status());
        $spec = json_decode($resSpec->body(), true);
        $this->assertSame('3.0.3', $spec['openapi']);
        $this->assertArrayHasKey('/v1/prestamos', $spec['paths']);
    }

    public function testApiExigeAutenticacionYControlaRbac(): void
    {
        $sinSesion = $this->container->apiRouter->despachar(new Request([], [], [], [
            'REQUEST_METHOD' => 'GET',
            'PATH_INFO'      => '/v1/materiales',
        ]));
        $this->assertSame(401, $sinSesion->status());

        // Autenticamos como un lector activo real de la BD de pruebas
        $lectorId = (int)$this->container->pdo->query("SELECT id FROM usuarios WHERE rol = 'lector' AND activo = 1 LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $lectorId);
        $_SESSION['uid'] = $lectorId;

        $catalogo = $this->container->apiRouter->despachar(new Request(['q' => ''], [], [], [
            'REQUEST_METHOD' => 'GET',
            'PATH_INFO'      => '/v1/materiales',
        ]));
        $this->assertSame(200, $catalogo->status());
        $json = json_decode($catalogo->body(), true);
        $this->assertGreaterThan(0, $json['total']);
        $this->assertArrayNotHasKey('ubicacion', $json['items'][0]); // Privacidad del lector verificada

        // Lector NO puede acceder a /v1/usuarios (403)
        $prohibido = $this->container->apiRouter->despachar(new Request([], [], [], [
            'REQUEST_METHOD' => 'GET',
            'PATH_INFO'      => '/v1/usuarios',
        ]));
        $this->assertSame(403, $prohibido->status());
    }

    public function testFlujoCompletoApiCatalogoPrestamoDevolucionConLimpieza(): void
    {
        $biblioId = (int)$this->container->pdo->query("SELECT id FROM usuarios WHERE rol = 'bibliotecaria' AND activo = 1 LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $biblioId);
        $_SESSION['uid'] = $biblioId;

        // Creamos un lector temporal limpio (sin vencidos ni perdidos) y lo limpiamos en finally
        $dniTemp = '99' . substr((string)random_int(100000, 999999), 0, 6);
        $this->container->pdo->prepare(
            "INSERT INTO usuarios (dni, nombres, apellidos, correo, clave_hash, rol, tipo_lector, grado, seccion, periodo, activo, debe_cambiar_clave)
             VALUES (?, 'Lector', 'Integracion', ?, ?, 'lector', 'estudiante', '5to', 'A', '2026', 1, 0)"
        )->execute([$dniTemp, "it_{$dniTemp}@iesanjuan.edu.pe", password_hash('Test2026', PASSWORD_DEFAULT)]);
        $lectorId = (int)$this->container->pdo->lastInsertId();

        $codigoPrueba = 'TEST-IT-' . substr(bin2hex(random_bytes(4)), 0, 8);
        $materialId = null;
        $prestamoId = null;

        try {
            // 1. Crear material vía API POST /v1/materiales
            $crearMat = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'POST',
                'PATH_INFO'      => '/v1/materiales',
            ], (string)json_encode([
                'codigo'         => $codigoPrueba,
                'titulo'         => 'Libro Integración Clean Architecture',
                'autor'          => 'Autor Prueba',
                'area'           => 'Comunicación',
                'cantidad_total' => 2,
                'ubicacion'      => 'Estante TEST',
            ])));
            $this->assertSame(201, $crearMat->status(), $crearMat->body());
            $materialId = (int)json_decode($crearMat->body(), true)['id'];

            // 2. Registrar préstamo vía API POST /v1/prestamos
            $vence = date('Y-m-d', strtotime('+5 days'));
            $crearPre = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'POST',
                'PATH_INFO'      => '/v1/prestamos',
            ], (string)json_encode([
                'lector_id'              => $lectorId,
                'material_id'            => $materialId,
                'fecha_vencimiento'      => $vence,
                'observacion'            => 'Prueba integración',
                'confirmar_advertencias' => true,
            ])));
            $this->assertSame(201, $crearPre->status(), $crearPre->body());
            $prestamoId = (int)json_decode($crearPre->body(), true)['prestamo_id'];

            // 3. Verificar disponibilidad actualizada (2 - 1 = 1)
            $verMat = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'GET',
                'PATH_INFO'      => '/v1/materiales/' . $materialId,
            ]));
            $this->assertSame(200, $verMat->status());
            $this->assertSame(1, json_decode($verMat->body(), true)['material']['disponibles']);

            // 4. Registrar devolución en buen estado
            $devolver = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'POST',
                'PATH_INFO'      => "/v1/prestamos/{$prestamoId}/devolucion",
            ], (string)json_encode([
                'resultado'   => 'bueno',
                'observacion' => 'Devuelto OK',
            ])));
            $this->assertSame(200, $devolver->status(), $devolver->body());
            $this->assertSame('devuelto', json_decode($devolver->body(), true)['estado_final']);

            // 5. Verificar reportes y alertas vía API
            $rep = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'GET',
                'PATH_INFO'      => '/v1/reportes/mensual',
            ]));
            $this->assertSame(200, $rep->status());
            $this->assertArrayHasKey('filas', json_decode($rep->body(), true));

            $al = $this->container->apiRouter->despachar(new Request([], [], [], [
                'REQUEST_METHOD' => 'GET',
                'PATH_INFO'      => '/v1/alertas',
            ]));
            $this->assertSame(200, $al->status());
        } finally {
            if ($prestamoId !== null) {
                $this->container->pdo->prepare('DELETE FROM renovaciones WHERE prestamo_id = ?')->execute([$prestamoId]);
                $this->container->pdo->prepare('DELETE FROM prestamos WHERE id = ?')->execute([$prestamoId]);
            }
            if ($materialId !== null) {
                $this->container->pdo->prepare('DELETE FROM movimientos_inventario WHERE material_id = ?')->execute([$materialId]);
                $this->container->pdo->prepare('DELETE FROM materiales WHERE id = ?')->execute([$materialId]);
            }
            $this->container->pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$lectorId]);
        }
    }

    public function testWebRouterRenderizaLoginYRedireccionSinSesion(): void
    {
        $resLogin = $this->container->webRouter->despachar(new Request(['p' => 'login'], [], [], ['REQUEST_METHOD' => 'GET']));
        $this->assertSame(200, $resLogin->status());
        $this->assertStringContainsString('Iniciar sesión', $resLogin->body());

        $resRedir = $this->container->webRouter->despachar(new Request(['p' => 'catalogo'], [], [], ['REQUEST_METHOD' => 'GET']));
        $this->assertSame(302, $resRedir->status());
    }

    public function testWebRouterRenderizaPantallasLectorYBloqueaAdmin(): void
    {
        $lector = $this->container->pdo->query("SELECT id FROM usuarios WHERE rol = 'lector' AND activo = 1 AND debe_cambiar_clave = 0 LIMIT 1")->fetch();
        $matId = (int)$this->container->pdo->query('SELECT id FROM materiales WHERE activo = 1 LIMIT 1')->fetchColumn();
        if (!$lector) {
            $this->markTestSkipped('Sin lector activo sin cambio clave obligatorio.');
        }

        $_SESSION['uid'] = (int)$lector['id'];
        foreach (['inicio', 'catalogo', 'mis_prestamos', 'cambiar_clave'] as $ruta) {
            $r = $this->container->webRouter->despachar(new Request(['p' => $ruta], [], [], ['REQUEST_METHOD' => 'GET']));
            $this->assertSame(200, $r->status(), "Ruta lector $ruta falló");
        }
        if ($matId > 0) {
            $rMat = $this->container->webRouter->despachar(new Request(['p' => 'material_ver', 'id' => (string)$matId], [], [], ['REQUEST_METHOD' => 'GET']));
            $this->assertSame(200, $rMat->status());
        }
        $r403 = $this->container->webRouter->despachar(new Request(['p' => 'usuarios'], [], [], ['REQUEST_METHOD' => 'GET']));
        $this->assertSame(403, $r403->status());
    }

    public function testWebRouterRenderizaPantallasPersonalYAdmin(): void
    {
        $biblio = $this->container->pdo->query("SELECT id, debe_cambiar_clave FROM usuarios WHERE rol = 'bibliotecaria' AND activo = 1 LIMIT 1")->fetch();
        $admin = $this->container->pdo->query("SELECT id, debe_cambiar_clave FROM usuarios WHERE rol = 'admin' AND activo = 1 LIMIT 1")->fetch();
        $matId = (int)$this->container->pdo->query('SELECT id FROM materiales WHERE activo = 1 LIMIT 1')->fetchColumn();

        if ($biblio) {
            $restaurarBib = (int)$biblio['debe_cambiar_clave'];
            try {
                if ($restaurarBib === 1) {
                    $this->container->pdo->prepare('UPDATE usuarios SET debe_cambiar_clave = 0 WHERE id = ?')->execute([$biblio['id']]);
                }
                $_SESSION['uid'] = (int)$biblio['id'];
                foreach (['inicio', 'catalogo', 'material_form', 'importar', 'prestamos', 'prestamo_nuevo', 'prestamos_anuales', 'prestamo_anual', 'textos_anuales', 'asignaturas_anuales', 'historial', 'alertas', 'reportes', 'reglas'] as $ruta) {
                    $r = $this->container->webRouter->despachar(new Request(['p' => $ruta], [], [], ['REQUEST_METHOD' => 'GET']));
                    $this->assertSame(200, $r->status(), "Ruta bibliotecaria $ruta falló");
                }
                if ($matId > 0) {
                    $rEst = $this->container->webRouter->despachar(new Request(['p' => 'material_estado', 'id' => (string)$matId], [], [], ['REQUEST_METHOD' => 'GET']));
                    $this->assertSame(200, $rEst->status());
                }
                $rBusq = $this->container->webRouter->despachar(new Request(['p' => 'api_buscar', 'tipo' => 'material', 'q' => 'a'], [], [], ['REQUEST_METHOD' => 'GET']));
                $this->assertSame(200, $rBusq->status());
                $rCod = $this->container->webRouter->despachar(new Request(['p' => 'api_codigo', 'accion' => 'sugerir', 'area' => 'Historia', 'titulo' => 'Peru', 'anio' => '2026'], [], [], ['REQUEST_METHOD' => 'GET']));
                $this->assertSame(200, $rCod->status());
            } finally {
                if ($restaurarBib === 1) {
                    $this->container->pdo->prepare('UPDATE usuarios SET debe_cambiar_clave = 1 WHERE id = ?')->execute([$biblio['id']]);
                }
            }
        }

        if ($admin) {
            $restaurarAdm = (int)$admin['debe_cambiar_clave'];
            try {
                if ($restaurarAdm === 1) {
                    $this->container->pdo->prepare('UPDATE usuarios SET debe_cambiar_clave = 0 WHERE id = ?')->execute([$admin['id']]);
                }
                $_SESSION['uid'] = (int)$admin['id'];
                foreach (['inicio', 'usuarios', 'usuario_form', 'padron', 'roles'] as $ruta) {
                    $r = $this->container->webRouter->despachar(new Request(['p' => $ruta], [], [], ['REQUEST_METHOD' => 'GET']));
                    $this->assertSame(200, $r->status(), "Ruta admin $ruta falló");
                }
            } finally {
                if ($restaurarAdm === 1) {
                    $this->container->pdo->prepare('UPDATE usuarios SET debe_cambiar_clave = 1 WHERE id = ?')->execute([$admin['id']]);
                }
            }
        }
    }
}
