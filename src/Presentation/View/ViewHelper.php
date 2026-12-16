<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\View;

use Biblioteca\Application\Shared\Port\CatalogoFotosProviderInterface;
use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;
use Biblioteca\Presentation\Http\PhpSessionStore;

/**
 * Helpers puros de presentación para plantillas (reemplaza vista.php + ui.php + helpers.php).
 */
final class ViewHelper
{
    private const ICONOS = [
        'home' => 'dashboard', 'book' => 'menu_book', 'swap' => 'assignment_return', 'list' => 'assignment',
        'clock' => 'history', 'bell' => 'notifications', 'chart' => 'bar_chart', 'upload' => 'upload_file',
        'sliders' => 'tune', 'users' => 'group', 'shield' => 'verified_user', 'key' => 'lock', 'logout' => 'logout',
        'search' => 'search', 'plus' => 'add', 'arrow' => 'arrow_forward', 'check' => 'check_circle', 'info' => 'info',
        'school' => 'school', 'person' => 'person', 'mail' => 'mail', 'back' => 'arrow_back', 'menu' => 'menu',
        'close' => 'close', 'shelf' => 'shelves', 'calendar' => 'calendar_month', 'more_horiz' => 'more_horiz',
        'download' => 'download',
    ];

    private const PORTADAS_PROTOTIPO = [
        'cien anos de soledad' => 'cien-anos-de-soledad',
        'los rios profundos'   => 'los-rios-profundos',
        'el principito'        => 'el-principito',
        'cosmos'               => 'cosmos',
    ];

    public function __construct(
        private readonly PhpSessionStore $session,
        private readonly CatalogoFotosProviderInterface $fotos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ClockInterface $clock,
        private readonly string $appNombre,
    ) {
    }

    public function appNombre(): string
    {
        return $this->appNombre;
    }

    /** @param array<string, string> $errores */
    public function errorCampo(array $errores, string $campo): string
    {
        return isset($errores[$campo]) ? '<span class="error-campo">' . $this->e($errores[$campo]) . '</span>' : '';
    }

    public function e(mixed $texto): string
    {
        return htmlspecialchars((string)($texto ?? ''), ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string, mixed> $params */
    public function url(string $pagina = '', array $params = []): string
    {
        $q = $pagina !== '' ? ['p' => $pagina] + $params : $params;
        return 'index.php' . ($q !== [] ? '?' . http_build_query($q) : '');
    }

    public function csrfCampo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . $this->e($this->session->csrfToken()) . '">';
    }

    public function hoy(): string
    {
        return $this->clock->hoy();
    }

    public function fechaEs(?string $f, bool $conHora = false): string
    {
        if (!$f) {
            return '—';
        }
        $t = strtotime($f);
        return $t ? date($conHora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
    }

    public function diasEntre(string $desde, string $hasta): int
    {
        return FechaCalendario::diasEntre($desde, $hasta);
    }

    /** @param array<string, mixed> $u */
    public function nombreCompleto(array $u): string
    {
        return trim(((string)($u['nombres'] ?? '')) . ' ' . ((string)($u['apellidos'] ?? '')));
    }

    public function puede(?Usuario $usuario, string $permiso): bool
    {
        return PoliticaPermisos::puede($usuario, $permiso);
    }

    public function icono(string $nombre): string
    {
        $simbolo = self::ICONOS[$nombre] ?? 'info';
        return '<svg class="material-symbols-outlined" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#ui-' . $simbolo . '"></use></svg>';
    }

    /** @return list<array{src: string, width: int, height: int}> */
    public function fotosMaterial(string $codigo): array
    {
        return $this->fotos->fotosDeMaterial($codigo);
    }

    /** @param Material|array<string, mixed> $material */
    public function portada(Material|array $material, string $clase = ''): string
    {
        $codigo = $material instanceof Material ? $material->codigo : (string)($material['codigo'] ?? '');
        $titulo = $material instanceof Material ? $material->titulo : (string)($material['titulo'] ?? '');
        $autor = $material instanceof Material ? ($material->autor ?? '') : (string)($material['autor'] ?? '');

        $fotos = $this->fotos->fotosDeMaterial($codigo);
        if ($fotos !== []) {
            $foto = $fotos[0];
            return '<div class="libro-portada portada-imagen portada-fotografica ' . $this->e($clase) . '"><img src="' . $this->e($foto['src']) . '" alt="Portada de ' . $this->e($titulo) . '" width="' . $foto['width'] . '" height="' . $foto['height'] . '" loading="lazy" decoding="async"><b>' . $this->e($codigo) . '</b></div>';
        }
        $clave = mb_strtolower(TextoNormalizador::sinTildes(trim($titulo)), 'UTF-8');
        if (isset(self::PORTADAS_PROTOTIPO[$clave])) {
            return '<div class="libro-portada portada-imagen ' . $this->e($clase) . '" aria-hidden="true"><img src="assets/img/portadas/' . self::PORTADAS_PROTOTIPO[$clave] . '.jpg" alt="" loading="lazy"><b>' . $this->e($codigo) . '</b></div>';
        }
        return '<div class="libro-portada ' . $this->e($clase) . '" aria-hidden="true"><span>' . $this->icono('book') . '</span><strong>' . $this->e($titulo) . '</strong><small>' . $this->e($autor) . '</small><b>' . $this->e($codigo) . '</b></div>';
    }

    /** @param Material|array<string, mixed> $material */
    public function portadaZoom(Material|array $material, string $clase = ''): string
    {
        $codigo = $material instanceof Material ? $material->codigo : (string)($material['codigo'] ?? '');
        $titulo = $material instanceof Material ? $material->titulo : (string)($material['titulo'] ?? '');

        $fotos = $this->fotos->fotosDeMaterial($codigo);
        if ($fotos === []) {
            return $this->portada($material, $clase);
        }
        $foto = $fotos[0];
        $tipo = $clase === 'portada-mini' ? ' portada-zoom-mini' : '';
        return '<button type="button" class="portada-zoom' . $tipo . '" data-zoom-imagen data-src="' . $this->e($foto['src']) . '" data-alt="Portada de ' . $this->e($titulo) . '" aria-label="Ampliar portada de ' . $this->e($titulo) . '">' . $this->portada($material, $clase) . '<span class="lupa-imagen" aria-hidden="true">' . $this->icono('search') . '</span></button>';
    }

    public function metrica(string $titulo, int|string $valor, string $detalle, string $ico = 'book', string $tono = ''): string
    {
        return '<article class="metrica ' . $this->e($tono) . '"><div><span>' . $this->e($titulo) . '</span>' . $this->icono($ico) . '</div><strong>' . $this->e($valor) . '</strong><small>' . $this->e($detalle) . '</small></article>';
    }

    public function encabezado(string $titulo, string $sub = '', string $acciones = ''): string
    {
        $html = '<div class="encabezado"><div><h1>' . $this->e($titulo) . '</h1>';
        if ($sub !== '') {
            $html .= '<p class="sub">' . $this->e($sub) . '</p>';
        }
        $html .= '</div>' . ($acciones !== '' ? '<div class="acciones">' . $acciones . '</div>' : '') . '</div>';
        return $html;
    }

    /** @param Material|array<string, mixed> $material */
    public function disponibilidadHtml(Material|array $material): string
    {
        $activo = $material instanceof Material ? $material->activo : (bool)($material['activo'] ?? false);
        $d = $material instanceof Material ? $material->disponibles() : (int)($material['disponibles'] ?? 0);
        if (!$activo) {
            return '<span class="estado est-gris">Inactivo</span>';
        }
        if ($d === 0) {
            return '<span class="estado est-rojo">No disponible</span>';
        }
        if ($d === 1) {
            return '<span class="estado est-ambar">1 disponible</span>';
        }
        return '<span class="estado est-verde">' . $d . ' disponibles</span>';
    }

    /** @param array<string, mixed> $p */
    public function estadoPrestamoHtml(array $p): string
    {
        switch ($p['estado']) {
            case 'devuelto': return '<span class="estado est-gris">Devuelto</span>';
            case 'perdido':  return '<span class="estado est-rojo">Perdido · reposición pendiente</span>';
            case 'repuesto': return '<span class="estado est-gris">Perdido · repuesto</span>';
        }
        $dias = $this->diasEntre($this->hoy(), (string)$p['fecha_vencimiento']);
        if ($dias < 0) {
            return '<span class="estado est-rojo">Plazo vencido · ' . abs($dias) . ' d</span>';
        }
        $diasAlerta = $this->configuracion->obtenerReglas()->diasAlertaProximo;
        if ($dias <= $diasAlerta) {
            return '<span class="estado est-ambar">' . ($dias === 0 ? 'Vence hoy' : "Vence en $dias d") . '</span>';
        }
        return '<span class="estado est-verde">Vigente</span>';
    }

    /** @param array<string, mixed> $params */
    public function enlacesPaginacion(int $total, int $porPagina, int $pag, string $pagina, array $params): string
    {
        $paginas = (int)ceil($total / max(1, $porPagina));
        if ($paginas <= 1) {
            return '';
        }
        $h = '<nav class="paginacion">';
        if ($pag > 1) {
            $h .= '<a href="' . $this->e($this->url($pagina, ['pag' => $pag - 1] + $params)) . '">‹ Anterior</a>';
        }
        $h .= '<span>Página ' . $pag . ' de ' . $paginas . '</span>';
        if ($pag < $paginas) {
            $h .= '<a href="' . $this->e($this->url($pagina, ['pag' => $pag + 1] + $params)) . '">Siguiente ›</a>';
        }
        return $h . '</nav>';
    }

    /** @return list<array{0: string, 1: string, 2: ?string, 3: string}> */
    public function menu(): array
    {
        return [
            ['inicio',        'Inicio',             null,                  'home'],
            ['catalogo',      'Catálogo',           'catalogo.consultar',  'book'],
            ['prestamos',         'Préstamos',          'prestamos.gestionar', 'swap'],
            ['prestamos_anuales', 'Préstamos anuales',  'prestamos.anuales',   'book'],
            ['mis_prestamos',     'Mis préstamos',      'historial.propio',    'list'],
            ['historial',     'Historial',          'historial.general',   'clock'],
            ['alertas',       'Alertas',            'alertas.ver',         'bell'],
            ['reportes',      'Reportes',           'reportes.generar',    'chart'],
            ['importar',      'Importar catálogo',  'catalogo.importar',   'upload'],
            ['reglas',        'Reglas de préstamo', 'prestamos.reglas',    'sliders'],
            ['usuarios',      'Usuarios',           'usuarios.gestionar',  'users'],
            ['padron',        'Padrón anual',       'usuarios.gestionar',  'upload'],
            ['roles',         'Roles y permisos',   'usuarios.gestionar',  'shield'],
        ];
    }

    public function prepararHtmlResponsive(string $html): string
    {
        if (!str_contains($html, '<table')) {
            return $html;
        }
        return preg_replace_callback('~<table\b([^>]*)>(.*?)</table>~s', function (array $tabla): string {
            if (preg_match('/\bmatriz\b/', $tabla[1])) {
                return $tabla[0];
            }
            preg_match_all('~<th\b[^>]*>(.*?)</th>~s', $tabla[2], $cabeceras);
            $etiquetas = array_map(
                static fn(string $h): string => trim(html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8')),
                $cabeceras[1],
            );
            $contenido = preg_replace_callback('~<tbody\b([^>]*)>(.*?)</tbody>~s', function (array $cuerpo) use ($etiquetas): string {
                $filas = preg_replace_callback('~<tr\b([^>]*)>(.*?)</tr>~s', function (array $fila) use ($etiquetas): string {
                    $indice = 0;
                    $celdas = preg_replace_callback('~<td\b([^>]*)>~s', function (array $celda) use (&$indice, $etiquetas): string {
                        $etiqueta = $etiquetas[$indice++] ?? '';
                        if (str_contains($celda[1], 'data-label=')) {
                            return $celda[0];
                        }
                        return '<td' . $celda[1] . ' data-label="' . $this->e($etiqueta) . '">';
                    }, $fila[2]);
                    return '<tr' . $fila[1] . '>' . $celdas . '</tr>';
                }, $cuerpo[2]);
                return '<tbody' . $cuerpo[1] . '>' . $filas . '</tbody>';
            }, $tabla[2]);
            return '<table' . $tabla[1] . ' data-responsive="true">' . $contenido . '</table>';
        }, $html) ?? $html;
    }
}
