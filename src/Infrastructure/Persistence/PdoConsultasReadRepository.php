<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Application\Consultas\GenerarReporte;
use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

final class PdoConsultasReadRepository implements ConsultasReadRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function contarAlertasTotales(int $diasAnticipacion, string $hoy): int
    {
        $st1 = $this->pdo->prepare(
            "SELECT COUNT(*) FROM prestamos WHERE estado = 'activo' AND fecha_vencimiento <= DATE_ADD(?, INTERVAL ? DAY)"
        );
        $st1->execute([$hoy, $diasAnticipacion]);
        $st2 = $this->pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'perdido'");
        return (int)$st1->fetchColumn() + (int)$st2->fetchColumn();
    }

    public function obtenerAlertas(int $diasAnticipacion, string $hoy): array
    {
        $base = 'SELECT p.*, m.codigo, m.titulo, m.ubicacion, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion, u.correo
                 FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id';

        $stVenc = $this->pdo->prepare("$base WHERE p.estado = 'activo' AND p.fecha_vencimiento < ? ORDER BY p.fecha_vencimiento, u.grado, u.seccion");
        $stVenc->execute([$hoy]);

        $stProx = $this->pdo->prepare("$base WHERE p.estado = 'activo' AND p.fecha_vencimiento BETWEEN ? AND DATE_ADD(?, INTERVAL ? DAY) ORDER BY p.fecha_vencimiento");
        $stProx->execute([$hoy, $hoy, $diasAnticipacion]);

        $stPend = $this->pdo->prepare(
            "SELECT u.id, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion,
                    SUM(p.estado = 'activo') AS activos,
                    SUM(p.estado = 'activo' AND p.fecha_vencimiento < ?) AS vencidos,
                    SUM(p.estado = 'perdido') AS perdidos,
                    GROUP_CONCAT(m.titulo ORDER BY p.fecha_vencimiento SEPARATOR ' · ') AS materiales
             FROM prestamos p JOIN usuarios u ON u.id = p.lector_id JOIN materiales m ON m.id = p.material_id
             WHERE p.estado IN ('activo','perdido')
             GROUP BY u.id ORDER BY vencidos DESC, perdidos DESC, u.grado, u.seccion, u.apellidos"
        );
        $stPend->execute([$hoy]);

        return [
            'vencidos'   => $stVenc->fetchAll(),
            'proximos'   => $stProx->fetchAll(),
            'pendientes' => $stPend->fetchAll(),
        ];
    }

    public function listarHistorialGeneral(string $texto, string $estado, string $desde, string $hasta, int $offset, int $limite): array
    {
        $where = ['1=1'];
        $params = [];
        if ($estado !== '') {
            $where[] = 'p.estado = ?';
            $params[] = $estado;
        }
        if ($desde !== '') {
            $where[] = 'p.fecha_prestamo >= ?';
            $params[] = "$desde 00:00:00";
        }
        if ($hasta !== '') {
            $where[] = 'p.fecha_prestamo <= ?';
            $params[] = "$hasta 23:59:59";
        }
        if ($texto !== '') {
            $like = "%$texto%";
            $where[] = "(u.dni LIKE ? OR CONCAT(u.nombres,' ',u.apellidos) LIKE ? OR m.codigo LIKE ? OR m.titulo LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
                JOIN usuarios r ON r.id = p.registrado_por LEFT JOIN usuarios d ON d.id = p.recibido_por
                WHERE ' . implode(' AND ', $where);

        $stTotal = $this->pdo->prepare("SELECT COUNT(*) $sql");
        $stTotal->execute($params);
        $total = (int)$stTotal->fetchColumn();

        $st = $this->pdo->prepare(
            "SELECT p.*, m.codigo, m.titulo, u.nombres, u.apellidos, u.dni,
                    CONCAT(r.nombres,' ',r.apellidos) AS registro, CONCAT(d.nombres,' ',d.apellidos) AS recepcion
             $sql ORDER BY p.fecha_prestamo DESC LIMIT $limite OFFSET $offset"
        );
        $st->execute($params);

        return ['total' => $total, 'items' => $st->fetchAll()];
    }

    public function obtenerMisPrestamos(int $lectorId, int $offset, int $limite): array
    {
        $stAct = $this->pdo->prepare(
            "SELECT p.*, m.codigo, m.titulo, m.autor, a.anio AS anio_anual
             FROM prestamos p JOIN materiales m ON m.id = p.material_id
             LEFT JOIN prestamos_anuales a ON a.prestamo_id = p.id
             WHERE p.lector_id = ? AND p.estado IN ('activo','perdido') ORDER BY p.fecha_vencimiento"
        );
        $stAct->execute([$lectorId]);

        $stTot = $this->pdo->prepare("SELECT COUNT(*) FROM prestamos WHERE lector_id = ? AND estado IN ('devuelto','repuesto')");
        $stTot->execute([$lectorId]);

        $stHis = $this->pdo->prepare(
            "SELECT p.*, m.codigo, m.titulo, m.autor FROM prestamos p JOIN materiales m ON m.id = p.material_id
             WHERE p.lector_id = ? AND p.estado IN ('devuelto','repuesto') ORDER BY p.fecha_prestamo DESC LIMIT $limite OFFSET $offset"
        );
        $stHis->execute([$lectorId]);

        return [
            'activos'         => $stAct->fetchAll(),
            'total_historial' => (int)$stTot->fetchColumn(),
            'historial'       => $stHis->fetchAll(),
        ];
    }

    public function obtenerResumenPanelLector(int $lectorId): array
    {
        $stLec = $this->pdo->prepare(
            "SELECT p.*, m.codigo, m.titulo, m.autor FROM prestamos p JOIN materiales m ON m.id = p.material_id
             WHERE p.lector_id = ? AND p.estado IN ('activo','perdido') ORDER BY p.fecha_vencimiento"
        );
        $stLec->execute([$lectorId]);

        $stSel = $this->pdo->query(PdoMaterialRepository::SQL_BASE . ' WHERE m.activo = 1 ORDER BY m.id DESC LIMIT 4');

        return [
            'lecturas'  => $stLec->fetchAll(),
            'seleccion' => $stSel->fetchAll(),
        ];
    }

    public function obtenerResumenPanelPersonal(int $anioActual): array
    {
        $inv = $this->pdo->query(
            'SELECT COUNT(*) AS titulos, COALESCE(SUM(cantidad_total),0) AS ejemplares,
                    COALESCE(SUM(disponibles),0) AS disponibles, COALESCE(SUM(prestados),0) AS prestados
             FROM (' . PdoMaterialRepository::SQL_BASE . ' WHERE m.activo = 1) inventario'
        )->fetch() ?: ['titulos' => 0, 'ejemplares' => 0, 'disponibles' => 0, 'prestados' => 0];

        $seg = $this->pdo->query(
            "SELECT p.*, m.codigo, m.titulo, u.nombres, u.apellidos, u.grado, u.seccion
             FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
             WHERE p.estado = 'activo' ORDER BY p.fecha_vencimiento LIMIT 6"
        )->fetchAll();

        $escasos = $this->pdo->query(
            PdoMaterialRepository::SQL_BASE . ' WHERE m.activo = 1 HAVING disponibles <= 1 ORDER BY disponibles, m.titulo LIMIT 4'
        )->fetchAll();

        $stMes = $this->pdo->prepare('SELECT MONTH(fecha_prestamo) AS mes, COUNT(*) AS n FROM prestamos WHERE YEAR(fecha_prestamo) = ? GROUP BY MONTH(fecha_prestamo)');
        $stMes->execute([$anioActual]);

        $stDev = $this->pdo->prepare("SELECT MONTH(fecha_devolucion) AS mes, COUNT(*) AS n FROM prestamos WHERE estado IN ('devuelto','repuesto') AND YEAR(fecha_devolucion) = ? GROUP BY MONTH(fecha_devolucion)");
        $stDev->execute([$anioActual]);

        $areas = $this->pdo->query("SELECT COALESCE(NULLIF(area,''),'General') AS area, COUNT(*) AS n FROM materiales WHERE activo = 1 GROUP BY area ORDER BY n DESC LIMIT 5")->fetchAll();

        return [
            'inventario'   => $inv,
            'seguimiento'  => $seg,
            'escasos'      => $escasos,
            'meses'        => $stMes->fetchAll(),
            'devoluciones' => $stDev->fetchAll(),
            'areas'        => $areas,
        ];
    }

    public function generarDatosReporte(string $tipo, string $desde, string $hasta, int $mes, int $anio, string $hoy, string $ahoraSql): array
    {
        $rango = [$desde . ' 00:00:00', $hasta . ' 23:59:59'];
        $periodo = 'Del ' . $this->fechaEs($desde) . ' al ' . $this->fechaEs($hasta);

        switch ($tipo) {
            case 'prestamos':
                $rs = $this->filas(
                    "SELECT p.*, m.codigo, m.titulo, m.area, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion,
                            CONCAT(r.nombres,' ',r.apellidos) AS responsable
                     FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
                     JOIN usuarios r ON r.id = p.registrado_por
                     WHERE p.fecha_prestamo BETWEEN ? AND ? ORDER BY p.fecha_prestamo",
                    $rango,
                );
                $estados = ['activo' => 'En préstamo', 'devuelto' => 'Devuelto', 'perdido' => 'Perdido', 'repuesto' => 'Repuesto'];
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo],
                    'periodo'  => $periodo,
                    'columnas' => ['Fecha y hora', 'Código', 'Título', 'Área', 'Lector', 'DNI', 'Grado/tipo', 'Vence', 'Estado', 'Registrado por'],
                    'filas'    => array_map(fn(array $r): array => [
                        $this->fechaEs($r['fecha_prestamo'], true), $r['codigo'], $r['titulo'], (string)$r['area'],
                        $this->nombre($r), $r['dni'], $this->lectorTxt($r), $this->fechaEs($r['fecha_vencimiento']),
                        $estados[$r['estado']] ?? $r['estado'], $r['responsable'],
                    ], $rs),
                ];

            case 'devoluciones':
                $rs = $this->filas(
                    "SELECT p.*, m.codigo, m.titulo, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion,
                            CONCAT(r.nombres,' ',r.apellidos) AS responsable
                     FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
                     JOIN usuarios r ON r.id = p.recibido_por
                     WHERE p.estado IN ('devuelto','perdido','repuesto') AND p.fecha_devolucion BETWEEN ? AND ? ORDER BY p.fecha_devolucion",
                    $rango,
                );
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo],
                    'periodo'  => $periodo,
                    'columnas' => ['Fecha y hora', 'Código', 'Título', 'Lector', 'Grado/tipo', 'Prestado', 'Vencía', 'Días de retraso', 'Condición', 'Recibido por'],
                    'filas'    => array_map(function (array $r): array {
                        $ret = max(0, FechaCalendario::diasEntre((string)$r['fecha_vencimiento'], substr((string)$r['fecha_devolucion'], 0, 10)));
                        $cond = $r['estado'] === 'devuelto' ? ($r['condicion_devolucion'] === 'deteriorado' ? 'Deteriorado' : 'Bueno') : 'Perdido';
                        return [
                            $this->fechaEs($r['fecha_devolucion'], true), $r['codigo'], $r['titulo'], $this->nombre($r), $this->lectorTxt($r),
                            $this->fechaEs($r['fecha_prestamo']), $this->fechaEs($r['fecha_vencimiento']), $ret, $cond, $r['responsable'],
                        ];
                    }, $rs),
                ];

            case 'pendientes':
                $rs = $this->filas(
                    "SELECT p.*, m.codigo, m.titulo, m.ubicacion, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion
                     FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
                     WHERE p.estado = 'activo' ORDER BY p.fecha_vencimiento, u.grado, u.seccion"
                );
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo],
                    'periodo'  => 'Situación al ' . $this->fechaEs($ahoraSql, true),
                    'columnas' => ['Código', 'Título', 'Lector', 'DNI', 'Grado/tipo', 'Prestado', 'Devolver hasta', 'Situación'],
                    'filas'    => array_map(function (array $r) use ($hoy): array {
                        $d = FechaCalendario::diasEntre($hoy, (string)$r['fecha_vencimiento']);
                        return [
                            $r['codigo'], $r['titulo'], $this->nombre($r), $r['dni'], $this->lectorTxt($r),
                            $this->fechaEs($r['fecha_prestamo']), $this->fechaEs($r['fecha_vencimiento']),
                            $d < 0 ? 'Vencido hace ' . abs($d) . ' día(s)' : 'Vigente',
                        ];
                    }, $rs),
                ];

            case 'deudores':
                $rs = $this->filas(
                    "SELECT u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion, u.correo,
                            SUM(p.estado = 'activo' AND p.fecha_vencimiento < ?) AS vencidos,
                            SUM(p.estado = 'perdido') AS perdidos,
                            MIN(CASE WHEN p.estado = 'activo' THEN p.fecha_vencimiento END) AS mas_antiguo,
                            GROUP_CONCAT(m.titulo SEPARATOR '; ') AS materiales
                     FROM prestamos p JOIN usuarios u ON u.id = p.lector_id JOIN materiales m ON m.id = p.material_id
                     WHERE (p.estado = 'activo' AND p.fecha_vencimiento < ?) OR p.estado = 'perdido'
                     GROUP BY u.id ORDER BY u.grado, u.seccion, u.apellidos",
                    [$hoy, $hoy],
                );
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo],
                    'periodo'  => 'Lectores con préstamos vencidos o libros perdidos sin reponer, al ' . $this->fechaEs($hoy),
                    'columnas' => ['Lector', 'DNI', 'Grado/tipo', 'Correo', 'Vencidos', 'Perdidos', 'Vencido desde', 'Materiales'],
                    'filas'    => array_map(fn(array $r): array => [
                        $this->nombre($r), $r['dni'], $this->lectorTxt($r), $r['correo'], (int)$r['vencidos'],
                        (int)$r['perdidos'], $this->fechaEs($r['mas_antiguo']), (string)$r['materiales'],
                    ], $rs),
                ];

            case 'mensual':
                $ini = sprintf('%04d-%02d-01', $anio, $mes);
                $fin = date('Y-m-t', (int)strtotime($ini));
                $r = [$ini . ' 00:00:00', $fin . ' 23:59:59'];
                $filas = [
                    ['Préstamos realizados', $this->contar('SELECT COUNT(*) FROM prestamos WHERE fecha_prestamo BETWEEN ? AND ?', $r)],
                    ['   · a estudiantes', $this->contar("SELECT COUNT(*) FROM prestamos p JOIN usuarios u ON u.id = p.lector_id WHERE u.tipo_lector = 'estudiante' AND p.fecha_prestamo BETWEEN ? AND ?", $r)],
                    ['   · a docentes', $this->contar("SELECT COUNT(*) FROM prestamos p JOIN usuarios u ON u.id = p.lector_id WHERE u.tipo_lector = 'docente' AND p.fecha_prestamo BETWEEN ? AND ?", $r)],
                    ['Devoluciones registradas', $this->contar("SELECT COUNT(*) FROM prestamos WHERE estado IN ('devuelto','repuesto') AND fecha_devolucion BETWEEN ? AND ?", $r)],
                    ['   · devueltas con retraso', $this->contar("SELECT COUNT(*) FROM prestamos WHERE estado IN ('devuelto','repuesto') AND fecha_devolucion BETWEEN ? AND ? AND DATE(fecha_devolucion) > fecha_vencimiento", $r)],
                    ['   · devueltas deterioradas', $this->contar("SELECT COUNT(*) FROM prestamos WHERE condicion_devolucion = 'deteriorado' AND fecha_devolucion BETWEEN ? AND ?", $r)],
                    ['Renovaciones autorizadas', $this->contar('SELECT COUNT(*) FROM renovaciones WHERE fecha BETWEEN ? AND ?', $r)],
                    ['Libros perdidos en préstamo', $this->contar("SELECT COUNT(*) FROM prestamos WHERE estado IN ('perdido','repuesto') AND fecha_devolucion BETWEEN ? AND ?", $r)],
                    ['Reposiciones recibidas', $this->contar('SELECT COUNT(*) FROM prestamos WHERE fecha_reposicion BETWEEN ? AND ?', $r)],
                    ['Lectores atendidos (distintos)', $this->contar('SELECT COUNT(DISTINCT lector_id) FROM prestamos WHERE fecha_prestamo BETWEEN ? AND ?', $r)],
                    ['Materiales nuevos registrados', $this->contar('SELECT COUNT(*) FROM materiales WHERE creado_en BETWEEN ? AND ?', $r)],
                    ['Préstamos pendientes al cierre del mes', $this->contar("SELECT COUNT(*) FROM prestamos WHERE fecha_prestamo <= ? AND (fecha_devolucion IS NULL OR fecha_devolucion > ?)", [$r[1], $r[1]])],
                ];
                foreach ($this->filas("SELECT COALESCE(NULLIF(m.area,''),'Sin área') AS area, COUNT(*) AS n FROM prestamos p JOIN materiales m ON m.id = p.material_id WHERE p.fecha_prestamo BETWEEN ? AND ? GROUP BY area ORDER BY n DESC", $r) as $a) {
                    $filas[] = ['Préstamos del área: ' . $a['area'], (int)$a['n']];
                }
                foreach ($this->filas('SELECT m.titulo, COUNT(*) AS n FROM prestamos p JOIN materiales m ON m.id = p.material_id WHERE p.fecha_prestamo BETWEEN ? AND ? GROUP BY m.id ORDER BY n DESC, m.titulo LIMIT 5', $r) as $i => $t) {
                    $filas[] = ['Más prestado #' . ($i + 1) . ': ' . $t['titulo'], (int)$t['n']];
                }
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo] . ' · ' . GenerarReporte::MESES[$mes] . ' ' . $anio,
                    'periodo'  => 'Del ' . $this->fechaEs($ini) . ' al ' . $this->fechaEs($fin),
                    'columnas' => ['Indicador', 'Cantidad'],
                    'filas'    => $filas,
                ];

            case 'anual':
                $filas = [];
                $tot = [0, 0, 0, 0, 0];
                for ($mm = 1; $mm <= 12; $mm++) {
                    $ini = sprintf('%04d-%02d-01', $anio, $mm);
                    $r = [$ini . ' 00:00:00', date('Y-m-t', (int)strtotime($ini)) . ' 23:59:59'];
                    $v = [
                        $this->contar('SELECT COUNT(*) FROM prestamos WHERE fecha_prestamo BETWEEN ? AND ?', $r),
                        $this->contar("SELECT COUNT(*) FROM prestamos WHERE estado IN ('devuelto','repuesto') AND fecha_devolucion BETWEEN ? AND ?", $r),
                        $this->contar('SELECT COUNT(*) FROM renovaciones WHERE fecha BETWEEN ? AND ?', $r),
                        $this->contar("SELECT COUNT(*) FROM prestamos WHERE estado IN ('perdido','repuesto') AND fecha_devolucion BETWEEN ? AND ?", $r),
                        $this->contar('SELECT COUNT(DISTINCT lector_id) FROM prestamos WHERE fecha_prestamo BETWEEN ? AND ?', $r),
                    ];
                    foreach ($v as $k => $x) {
                        $tot[$k] += $x;
                    }
                    $filas[] = array_merge([GenerarReporte::MESES[$mm]], $v);
                }
                $tot[4] = $this->contar('SELECT COUNT(DISTINCT lector_id) FROM prestamos WHERE YEAR(fecha_prestamo) = ?', [$anio]);
                $filas[] = array_merge(['TOTAL ' . $anio], $tot);
                return [
                    'titulo'   => GenerarReporte::TIPOS[$tipo] . ' ' . $anio,
                    'periodo'  => 'Año ' . $anio,
                    'columnas' => ['Mes', 'Préstamos', 'Devoluciones', 'Renovaciones', 'Pérdidas', 'Lectores atendidos'],
                    'filas'    => $filas,
                ];
        }

        return ['titulo' => '', 'periodo' => '', 'columnas' => [], 'filas' => []];
    }

    /** @param list<mixed> $params @return list<array<string, mixed>> */
    private function filas(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** @param list<mixed> $params */
    private function contar(string $sql, array $params = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return (int)$st->fetchColumn();
    }

    /** @param array<string, mixed> $r */
    private function nombre(array $r): string
    {
        return trim(((string)($r['nombres'] ?? '')) . ' ' . ((string)($r['apellidos'] ?? '')));
    }

    /** @param array<string, mixed> $r */
    private function lectorTxt(array $r): string
    {
        return !empty($r['grado']) ? $r['grado'] . ' ' . $r['seccion'] : ucfirst((string)($r['tipo_lector'] ?? ''));
    }

    private function fechaEs(?string $f, bool $conHora = false): string
    {
        if (!$f) {
            return '—';
        }
        $t = strtotime($f);
        return $t ? date($conHora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
    }
}
