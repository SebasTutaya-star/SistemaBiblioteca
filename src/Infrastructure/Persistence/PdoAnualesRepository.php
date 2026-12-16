<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;

final class PdoAnualesRepository implements AnualesRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function listarAsignaturas(bool $soloActivas = false): array
    {
        $where = $soloActivas ? ' WHERE activo = 1' : '';
        $st = $this->pdo->query("SELECT clave, nombre, activo FROM asignaturas_anuales{$where} ORDER BY nombre");
        return array_map(static fn(array $r): array => [
            'clave'  => (string)$r['clave'],
            'nombre' => (string)$r['nombre'],
            'activo' => (int)$r['activo'],
        ], $st->fetchAll());
    }

    public function agregarAsignatura(string $clave, string $nombre): bool
    {
        $st = $this->pdo->prepare('INSERT IGNORE INTO asignaturas_anuales (clave, nombre) VALUES (?, ?)');
        $st->execute([$clave, $nombre]);
        return $st->rowCount() > 0;
    }

    public function cambiarEstadoAsignatura(string $clave, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE asignaturas_anuales SET activo = ? WHERE clave = ?');
        $st->execute([$activo ? 1 : 0, $clave]);
    }

    public function listarTextosAnuales(): array
    {
        $st = $this->pdo->query(
            PdoMaterialRepository::SQL_BASE
            . ' JOIN asignaturas_anuales a ON a.nombre = m.area WHERE t.hasta_fin_periodo = 1 ORDER BY m.area, m.nivel, m.titulo'
        );
        return $st->fetchAll();
    }

    public function listarTextosPorArea(string $area): array
    {
        $st = $this->pdo->prepare(
            PdoMaterialRepository::SQL_BASE
            . ' WHERE m.activo = 1 AND t.activo = 1 AND t.hasta_fin_periodo = 1 AND m.area = ? ORDER BY m.titulo'
        );
        $st->execute([$area]);
        return $st->fetchAll();
    }

    public function obtenerCierreBloqueado(): string
    {
        $st = $this->pdo->query("SELECT valor FROM configuracion WHERE clave = 'fin_periodo_academico' FOR UPDATE");
        $v = $st->fetchColumn();
        return $v === false ? '' : (string)$v;
    }

    public function asignarTextoAnual(
        int $lectorId,
        int $anio,
        string $claveAsignatura,
        int $materialId,
        string $fechaLimite,
        ?string $observacion,
        int $asignadoPor,
    ): bool {
        $st = $this->pdo->prepare(
            'INSERT INTO asignaciones_anuales
                (lector_id, anio, asignatura, material_id, fecha_limite, observacion, asignado_por)
             SELECT ?, ?, a.clave, m.id, ?, ?, ?
             FROM asignaturas_anuales a JOIN materiales m ON m.area = a.nombre
             JOIN tipos_material t ON t.id = m.tipo_material_id
             WHERE a.clave = ? AND a.activo = 1 AND m.id = ? AND m.activo = 1
               AND t.activo = 1 AND t.hasta_fin_periodo = 1
             ON DUPLICATE KEY UPDATE id = asignaciones_anuales.id'
        );
        $st->execute([$lectorId, $anio, $fechaLimite, $observacion, $asignadoPor, $claveAsignatura, $materialId]);
        return $st->rowCount() > 0;
    }

    public function buscarAsignacionDetalle(int $id, bool $forUpdate = false): ?array
    {
        $bloqueo = $forUpdate ? ' FOR UPDATE' : '';
        $st = $this->pdo->prepare(
            "SELECT x.*, m.titulo, u.dni, u.nombres, u.apellidos, u.grado, u.seccion,
                    u.activo AS lector_activo, u.rol, u.tipo_lector
             FROM asignaciones_anuales x JOIN usuarios u ON u.id = x.lector_id
             JOIN materiales m ON m.id = x.material_id WHERE x.id = ?{$bloqueo}"
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ?: null;
    }

    public function existePrestamoAnual(int $lectorId, int $anio, string $asignatura): bool
    {
        $st = $this->pdo->prepare('SELECT prestamo_id FROM prestamos_anuales WHERE lector_id = ? AND anio = ? AND asignatura = ?');
        $st->execute([$lectorId, $anio, $asignatura]);
        return $st->fetchColumn() !== false;
    }

    public function registrarPrestamoAnual(
        int $prestamoId,
        int $lectorId,
        int $anio,
        string $asignatura,
        string $dni,
        string $nombres,
        string $apellidos,
        ?string $grado,
        ?string $seccion,
    ): void {
        $st = $this->pdo->prepare(
            'INSERT INTO prestamos_anuales (prestamo_id, lector_id, anio, asignatura, dni, nombres, apellidos, grado, seccion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$prestamoId, $lectorId, $anio, $asignatura, $dni, $nombres, $apellidos, $grado, $seccion]);
    }

    public function buscarPrestamoDeAsignacion(int $lectorId, int $anio, string $asignatura, bool $forUpdate = false): ?array
    {
        $bloqueo = $forUpdate ? ' FOR UPDATE' : '';
        $st = $this->pdo->prepare(
            "SELECT p.id, p.estado, p.fecha_prestamo, p.fecha_vencimiento, p.fecha_devolucion
             FROM prestamos_anuales a JOIN prestamos p ON p.id = a.prestamo_id
             WHERE a.lector_id = ? AND a.anio = ? AND a.asignatura = ?{$bloqueo}"
        );
        $st->execute([$lectorId, $anio, $asignatura]);
        $r = $st->fetch();
        return $r ?: null;
    }

    public function actualizarFechaLimiteAsignacion(int $asignacionId, string $fecha, ?int $prestamoId): void
    {
        $st = $this->pdo->prepare('UPDATE asignaciones_anuales SET fecha_limite = ? WHERE id = ?');
        $st->execute([$fecha, $asignacionId]);
        if ($prestamoId !== null) {
            $st2 = $this->pdo->prepare('UPDATE prestamos SET fecha_vencimiento = ? WHERE id = ?');
            $st2->execute([$fecha, $prestamoId]);
        }
    }

    public function actualizarFechaDevolucionReal(int $prestamoId, string $fecha): void
    {
        $st = $this->pdo->prepare('UPDATE prestamos SET fecha_devolucion = TIMESTAMP(?, COALESCE(TIME(fecha_devolucion), ?)) WHERE id = ?');
        $st->execute([$fecha, '00:00:00', $prestamoId]);
    }

    public function propagarFechaLimiteGeneral(string $fechaLimite, int $anio): void
    {
        $st1 = $this->pdo->prepare(
            "UPDATE asignaciones_anuales x
             LEFT JOIN prestamos_anuales a ON a.lector_id = x.lector_id AND a.anio = x.anio AND a.asignatura = x.asignatura
             LEFT JOIN prestamos p ON p.id = a.prestamo_id
             SET x.fecha_limite = ?
             WHERE x.anio = ? AND (p.id IS NULL OR p.estado = 'activo')"
        );
        $st1->execute([$fechaLimite, $anio]);

        $st2 = $this->pdo->prepare(
            "UPDATE prestamos p JOIN prestamos_anuales a ON a.prestamo_id = p.id
             SET p.fecha_vencimiento = ?
             WHERE a.anio = ? AND p.estado = 'activo'"
        );
        $st2->execute([$fechaLimite, $anio]);
    }

    public function listarSeguimientoPaginado(int $anio, string $texto, string $estado, string $hoy, int $offset, int $limite): array
    {
        $where = ['x.anio = ?'];
        $params = [$anio];

        if ($estado === 'pendiente') {
            $where[] = 'p.id IS NULL';
        } elseif ($estado === 'completado') {
            $where[] = 'p.id IS NOT NULL';
        } elseif ($estado === 'vencido') {
            $where[] = "p.estado = 'activo' AND p.fecha_vencimiento < ?";
            $params[] = $hoy;
        } elseif ($estado === 'activo') {
            $where[] = "p.estado = 'activo' AND p.fecha_vencimiento >= ?";
            $params[] = $hoy;
        } elseif ($estado !== 'todos') {
            $where[] = 'p.estado = ?';
            $params[] = $estado;
        }

        if ($texto !== '') {
            $where[] = "(COALESCE(a.dni, u.dni) LIKE ?
                      OR CONCAT(COALESCE(a.apellidos, u.apellidos), ' ', COALESCE(a.nombres, u.nombres)) LIKE ?
                      OR CONCAT(COALESCE(a.nombres, u.nombres), ' ', COALESCE(a.apellidos, u.apellidos)) LIKE ?
                      OR m.codigo LIKE ?)";
            array_push($params, ...array_fill(0, 4, "%$texto%"));
        }

        $sql = 'FROM asignaciones_anuales x
                JOIN usuarios u ON u.id = x.lector_id
                JOIN materiales m ON m.id = x.material_id
                LEFT JOIN prestamos_anuales a ON a.lector_id = x.lector_id AND a.anio = x.anio AND a.asignatura = x.asignatura
                LEFT JOIN prestamos p ON p.id = a.prestamo_id
                LEFT JOIN asignaturas_anuales s ON s.clave = x.asignatura
                JOIN usuarios r ON r.id = COALESCE(p.registrado_por, x.asignado_por)
                LEFT JOIN usuarios d ON d.id = p.recibido_por
                WHERE ' . implode(' AND ', $where);

        $stTot = $this->pdo->prepare("SELECT COUNT(*) $sql");
        $stTot->execute($params);
        $total = (int)$stTot->fetchColumn();

        $st = $this->pdo->prepare(
            "SELECT p.*, x.id AS asignacion_id, COALESCE(a.dni, u.dni) AS dni,
                    COALESCE(a.nombres, u.nombres) AS nombres, COALESCE(a.apellidos, u.apellidos) AS apellidos,
                    IF(p.id IS NULL, u.grado, a.grado) AS grado, IF(p.id IS NULL, u.seccion, a.seccion) AS seccion,
                    COALESCE(s.nombre, x.asignatura) AS asignatura, COALESCE(p.fecha_vencimiento, x.fecha_limite) AS fecha_limite,
                    COALESCE(p.observacion, x.observacion) AS nota,
                    m.titulo, m.codigo, CONCAT(r.nombres, ' ', r.apellidos) AS responsable,
                    CONCAT(d.nombres, ' ', d.apellidos) AS receptor
             $sql ORDER BY apellidos, nombres, x.lector_id, asignatura, x.id LIMIT $limite OFFSET $offset"
        );
        $st->execute($params);

        return ['total' => $total, 'items' => $st->fetchAll()];
    }

    public function listarPendientesDeLector(int $lectorId): array
    {
        $st = $this->pdo->prepare(
            'SELECT x.fecha_limite, m.codigo, m.titulo
             FROM asignaciones_anuales x JOIN materiales m ON m.id = x.material_id
             LEFT JOIN prestamos_anuales a ON a.lector_id = x.lector_id AND a.anio = x.anio AND a.asignatura = x.asignatura
             WHERE x.lector_id = ? AND a.prestamo_id IS NULL ORDER BY x.fecha_limite, m.titulo'
        );
        $st->execute([$lectorId]);
        return $st->fetchAll();
    }
}
