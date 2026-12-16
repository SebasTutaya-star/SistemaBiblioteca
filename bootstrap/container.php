<?php
declare(strict_types=1);

namespace Biblioteca\Bootstrap;

use Biblioteca\Application\Administracion\AplicarPadron;
use Biblioteca\Application\Administracion\CambiarEstadoUsuario;
use Biblioteca\Application\Administracion\ConsultarMatrizPermisos;
use Biblioteca\Application\Administracion\GuardarUsuario;
use Biblioteca\Application\Administracion\ListarUsuarios;
use Biblioteca\Application\Administracion\PrevisualizarPadron;
use Biblioteca\Application\Administracion\RestablecerClaveUsuario;
use Biblioteca\Application\Anuales\AsignarTextosAnuales;
use Biblioteca\Application\Anuales\ConfirmarEntregaAnual;
use Biblioteca\Application\Anuales\EditarFechaAnual;
use Biblioteca\Application\Anuales\GestionarAsignaturasAnuales;
use Biblioteca\Application\Anuales\ListarPrestamosAnuales;
use Biblioteca\Application\Anuales\ListarTextosAnuales;
use Biblioteca\Application\Catalogo\AplicarCatalogo;
use Biblioteca\Application\Catalogo\BuscarMateriales;
use Biblioteca\Application\Catalogo\CambiarEstadoMaterial;
use Biblioteca\Application\Catalogo\GenerarPlantillaImportacion;
use Biblioteca\Application\Catalogo\GuardarMaterial;
use Biblioteca\Application\Catalogo\PrevisualizarCatalogo;
use Biblioteca\Application\Catalogo\SugerirCodigo;
use Biblioteca\Application\Catalogo\VerificarCodigo;
use Biblioteca\Application\Catalogo\VerMaterial;
use Biblioteca\Application\Circulacion\BuscarParaCirculacion;
use Biblioteca\Application\Circulacion\ListarPrestamos;
use Biblioteca\Application\Circulacion\RegistrarDevolucion;
use Biblioteca\Application\Circulacion\RegistrarPrestamo;
use Biblioteca\Application\Circulacion\RegistrarReposicion;
use Biblioteca\Application\Circulacion\RenovarPrestamo;
use Biblioteca\Application\Configuracion\ActualizarReglasPrestamo;
use Biblioteca\Application\Configuracion\ConsultarReglasPrestamo;
use Biblioteca\Application\Configuracion\GuardarTipoMaterial;
use Biblioteca\Application\Consultas\ConsultarAlertas;
use Biblioteca\Application\Consultas\ConsultarHistorial;
use Biblioteca\Application\Consultas\ConsultarMisPrestamos;
use Biblioteca\Application\Consultas\GenerarReporte;
use Biblioteca\Application\Consultas\ObtenerPanel;
use Biblioteca\Application\Cuentas\ActualizarPerfil;
use Biblioteca\Application\Cuentas\CambiarClave;
use Biblioteca\Application\Cuentas\CerrarSesion;
use Biblioteca\Application\Cuentas\IniciarSesion;
use Biblioteca\Application\Cuentas\RestablecerClave;
use Biblioteca\Application\Cuentas\SolicitarRecuperacionClave;
use Biblioteca\Infrastructure\Clock\SystemClock;
use Biblioteca\Infrastructure\Config\AppConfig;
use Biblioteca\Infrastructure\Export\PdfReportExporter;
use Biblioteca\Infrastructure\Export\SpreadsheetService;
use Biblioteca\Infrastructure\Export\XlsxReportExporter;
use Biblioteca\Infrastructure\Mail\PhpNativeMailer;
use Biblioteca\Infrastructure\Media\JsonCatalogoFotosProvider;
use Biblioteca\Infrastructure\Persistence\PdoAnualesRepository;
use Biblioteca\Infrastructure\Persistence\PdoConfiguracionRepository;
use Biblioteca\Infrastructure\Persistence\PdoConnectionFactory;
use Biblioteca\Infrastructure\Persistence\PdoConsultasReadRepository;
use Biblioteca\Infrastructure\Persistence\PdoMaterialRepository;
use Biblioteca\Infrastructure\Persistence\PdoMovimientoInventarioRepository;
use Biblioteca\Infrastructure\Persistence\PdoPrestamoRepository;
use Biblioteca\Infrastructure\Persistence\PdoRecuperacionClaveRepository;
use Biblioteca\Infrastructure\Persistence\PdoRenovacionRepository;
use Biblioteca\Infrastructure\Persistence\PdoTipoMaterialRepository;
use Biblioteca\Infrastructure\Persistence\PdoTransactionManager;
use Biblioteca\Infrastructure\Persistence\PdoUsuarioRepository;
use Biblioteca\Infrastructure\Security\NativePasswordHasher;
use Biblioteca\Infrastructure\Security\RandomTokenGenerator;
use Biblioteca\Presentation\Api\ApiRouter;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;
use Biblioteca\Presentation\Web\Controller\AnualesController;
use Biblioteca\Presentation\Web\Controller\ApiInternaController;
use Biblioteca\Presentation\Web\Controller\AuthController;
use Biblioteca\Presentation\Web\Controller\CatalogoController;
use Biblioteca\Presentation\Web\Controller\CirculacionController;
use Biblioteca\Presentation\Web\Controller\ConsultasController;
use Biblioteca\Presentation\Web\Controller\CuentaController;
use Biblioteca\Presentation\Web\Controller\PanelController;
use Biblioteca\Presentation\Web\Controller\ReglasController;
use Biblioteca\Presentation\Web\Controller\UsuariosController;
use Biblioteca\Presentation\Web\WebRouter;

/**
 * Raíz de Composición (Composition Root) — único punto donde se ensamblan
 * las implementaciones concretas con las interfaces de Domain y Application.
 */
final class Container
{
    public readonly AppConfig $config;
    public readonly \PDO $pdo;
    public readonly PhpSessionStore $session;
    public readonly WebRouter $webRouter;
    public readonly ApiRouter $apiRouter;

    public function __construct(string $raizProyecto, string $raizPublica, ?\PDO $pdoExterno = null)
    {
        $this->config = AppConfig::cargar($raizProyecto, $raizPublica);

        date_default_timezone_set($this->config->zonaHoraria());
        mb_internal_encoding('UTF-8');

        if ($this->config->debug()) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
        }

        $this->pdo = $pdoExterno ?? PdoConnectionFactory::crear($this->config);

        // Adaptadores de Infraestructura
        $tx = new PdoTransactionManager($this->pdo);
        $clock = new SystemClock($this->config->zonaHoraria());
        $hasher = new NativePasswordHasher();
        $tokens = new RandomTokenGenerator();
        $mailer = new PhpNativeMailer($this->config->correoRemitente());
        $fotos = new JsonCatalogoFotosProvider($raizPublica);
        $spreadsheet = new SpreadsheetService();
        $exportadores = [
            new XlsxReportExporter($spreadsheet),
            new PdfReportExporter(),
        ];

        // Repositorios PDO
        $configRepo = new PdoConfiguracionRepository($this->pdo);
        $usuariosRepo = new PdoUsuarioRepository($this->pdo);
        $recuperacionRepo = new PdoRecuperacionClaveRepository($this->pdo);
        $tiposRepo = new PdoTipoMaterialRepository($this->pdo);
        $materialesRepo = new PdoMaterialRepository($this->pdo);
        $movimientosRepo = new PdoMovimientoInventarioRepository($this->pdo);
        $prestamosRepo = new PdoPrestamoRepository($this->pdo);
        $renovacionesRepo = new PdoRenovacionRepository($this->pdo);
        $anualesRepo = new PdoAnualesRepository($this->pdo);
        $consultasRepo = new PdoConsultasReadRepository($this->pdo);

        // Casos de uso (Application)
        $iniciarSesion = new IniciarSesion($usuariosRepo, $hasher, $clock);
        $cerrarSesion = new CerrarSesion();
        $cambiarClave = new CambiarClave($usuariosRepo, $hasher);
        $actualizarPerfil = new ActualizarPerfil($usuariosRepo, $this->config->forzarCambioClaveInicial());
        $solicitarRecuperacion = new SolicitarRecuperacionClave($usuariosRepo, $recuperacionRepo, $tokens, $mailer, $clock, $this->config->urlBase());
        $restablecerClave = new RestablecerClave($recuperacionRepo, $usuariosRepo, $tokens, $hasher, $clock);

        $listarUsuarios = new ListarUsuarios($usuariosRepo);
        $guardarUsuario = new GuardarUsuario($usuariosRepo, $configRepo, $hasher);
        $cambiarEstadoUsuario = new CambiarEstadoUsuario($usuariosRepo);
        $restablecerClaveUsuario = new RestablecerClaveUsuario($usuariosRepo, $hasher);
        $previsualizarPadron = new PrevisualizarPadron($usuariosRepo, $spreadsheet, $tokens);
        $aplicarPadron = new AplicarPadron($usuariosRepo, $configRepo, $hasher, $tx);
        $consultarMatriz = new ConsultarMatrizPermisos($usuariosRepo);

        $buscarMateriales = new BuscarMateriales($materialesRepo);
        $verMaterial = new VerMaterial($materialesRepo, $prestamosRepo, $movimientosRepo, $fotos);
        $guardarMaterial = new GuardarMaterial($materialesRepo, $tiposRepo, $movimientosRepo, $configRepo, $tx, $clock);
        $sugerirCodigo = new SugerirCodigo($materialesRepo);
        $verificarCodigo = new VerificarCodigo($materialesRepo, $configRepo);
        $cambiarEstadoMaterial = new CambiarEstadoMaterial($materialesRepo, $movimientosRepo, $tx);
        $previsualizarCatalogo = new PrevisualizarCatalogo($materialesRepo, $tiposRepo, $configRepo, $spreadsheet, $tokens, $clock);
        $aplicarCatalogo = new AplicarCatalogo($materialesRepo, $movimientosRepo, $tx);
        $generarPlantilla = new GenerarPlantillaImportacion($spreadsheet);

        $listarPrestamos = new ListarPrestamos($prestamosRepo, $configRepo, $clock);
        $registrarPrestamo = new RegistrarPrestamo($usuariosRepo, $materialesRepo, $tiposRepo, $prestamosRepo, $configRepo, $tx, $clock);
        $registrarDevolucion = new RegistrarDevolucion($prestamosRepo, $materialesRepo, $movimientosRepo, $tx, $clock);
        $renovarPrestamo = new RenovarPrestamo($prestamosRepo, $renovacionesRepo, $tx, $clock);
        $registrarReposicion = new RegistrarReposicion($prestamosRepo, $materialesRepo, $movimientosRepo, $tx, $clock);
        $buscarParaCirculacion = new BuscarParaCirculacion($usuariosRepo, $materialesRepo, $tiposRepo, $prestamosRepo, $configRepo, $clock);

        $consultarMisPrestamos = new ConsultarMisPrestamos($consultasRepo, $configRepo, $anualesRepo);
        $consultarHistorial = new ConsultarHistorial($consultasRepo);
        $consultarAlertas = new ConsultarAlertas($consultasRepo, $configRepo, $clock);
        $generarReporte = new GenerarReporte($consultasRepo, $clock, $exportadores);
        $obtenerPanel = new ObtenerPanel($consultasRepo, $prestamosRepo, $usuariosRepo, $configRepo, $clock);

        $consultarReglas = new ConsultarReglasPrestamo($configRepo, $tiposRepo);
        $actualizarReglas = new ActualizarReglasPrestamo($configRepo, $anualesRepo, $tx);
        $guardarTipo = new GuardarTipoMaterial($tiposRepo);

        $gestionarAsignaturas = new GestionarAsignaturasAnuales($anualesRepo, $materialesRepo, $tokens);
        $listarTextosAnuales = new ListarTextosAnuales($anualesRepo);
        $asignarTextosAnuales = new AsignarTextosAnuales($anualesRepo, $usuariosRepo, $tx);
        $confirmarEntregaAnual = new ConfirmarEntregaAnual($anualesRepo, $materialesRepo, $prestamosRepo, $tx, $clock);
        $editarFechaAnual = new EditarFechaAnual($anualesRepo, $tx, $clock);
        $listarPrestamosAnuales = new ListarPrestamosAnuales($anualesRepo, $clock);

        // Presentación
        $this->session = new PhpSessionStore();
        $csrf = new CsrfGuard($this->session);
        $viewHelper = new ViewHelper($this->session, $fotos, $configRepo, $clock, $this->config->appNombre());
        $viewRenderer = new ViewRenderer(
            $raizProyecto . '/templates',
            $raizPublica,
            $viewHelper,
            $this->session,
            $consultarAlertas,
        );

        $authController = new AuthController($iniciarSesion, $cerrarSesion, $solicitarRecuperacion, $restablecerClave, $this->session, $csrf, $viewRenderer, $viewHelper);
        $cuentaController = new CuentaController($cambiarClave, $actualizarPerfil, $this->config->forzarCambioClaveInicial(), $this->session, $csrf, $viewRenderer, $viewHelper);
        $panelController = new PanelController($obtenerPanel, $viewRenderer);
        $catalogoController = new CatalogoController($buscarMateriales, $verMaterial, $guardarMaterial, $cambiarEstadoMaterial, $previsualizarCatalogo, $aplicarCatalogo, $generarPlantilla, $materialesRepo, $tiposRepo, $this->session, $csrf, $viewRenderer, $viewHelper);
        $circulacionController = new CirculacionController($listarPrestamos, $registrarPrestamo, $registrarDevolucion, $renovarPrestamo, $registrarReposicion, $usuariosRepo, $materialesRepo, $prestamosRepo, $renovacionesRepo, $configRepo, $clock, $this->session, $csrf, $viewRenderer, $viewHelper);
        $consultasController = new ConsultasController($consultarMisPrestamos, $consultarHistorial, $consultarAlertas, $generarReporte, $viewRenderer);
        $reglasController = new ReglasController($consultarReglas, $actualizarReglas, $guardarTipo, $this->session, $csrf, $viewRenderer, $viewHelper);
        $usuariosController = new UsuariosController($listarUsuarios, $guardarUsuario, $cambiarEstadoUsuario, $restablecerClaveUsuario, $previsualizarPadron, $aplicarPadron, $consultarMatriz, $usuariosRepo, $configRepo, $this->session, $csrf, $viewRenderer, $viewHelper);
        $apiInternaController = new ApiInternaController($buscarParaCirculacion, $sugerirCodigo, $verificarCodigo);
        $anualesController = new AnualesController($listarPrestamosAnuales, $asignarTextosAnuales, $confirmarEntregaAnual, $editarFechaAnual, $listarTextosAnuales, $gestionarAsignaturas, $anualesRepo, $usuariosRepo, $configRepo, $clock, $this->session, $csrf, $viewRenderer, $viewHelper);

        $this->webRouter = new WebRouter(
            $usuariosRepo,
            $this->session,
            $viewRenderer,
            $viewHelper,
            $this->config->forzarCambioClaveInicial(),
            $authController,
            $cuentaController,
            $panelController,
            $catalogoController,
            $circulacionController,
            $consultasController,
            $reglasController,
            $usuariosController,
            $apiInternaController,
            $anualesController,
        );

        $this->apiRouter = new ApiRouter(
            $this->pdo,
            $usuariosRepo,
            $this->session,
            $clock,
            $viewRenderer,
            $this->config->urlBase(),
            $iniciarSesion,
            $cerrarSesion,
            $buscarMateriales,
            $verMaterial,
            $guardarMaterial,
            $cambiarEstadoMaterial,
            $sugerirCodigo,
            $verificarCodigo,
            $listarPrestamos,
            $registrarPrestamo,
            $registrarDevolucion,
            $renovarPrestamo,
            $registrarReposicion,
            $consultarMisPrestamos,
            $consultarHistorial,
            $consultarAlertas,
            $generarReporte,
            $consultarReglas,
            $actualizarReglas,
            $listarUsuarios,
            $guardarUsuario,
            $consultarMatriz,
        );
    }
}
