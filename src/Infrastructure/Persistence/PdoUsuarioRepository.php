<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;

final class PdoUsuarioRepository implements UsuarioRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? Usuario::desdeFila($r) : null;
    }

    public function buscarPorCorreo(string $correo): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE correo = ?');
        $st->execute([$correo]);
        $r = $st->fetch();
        return $r ? Usuario::desdeFila($r) : null;
    }

    public function buscarPorDni(string $dni): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE dni = ?');
        $st->execute([$dni]);
        $r = $st->fetch();
        return $r ? Usuario::desdeFila($r) : null;
    }

    public function existeDni(string $dni, int $excluirId = 0): bool
    {
        $st = $this->pdo->prepare('SELECT id FROM usuarios WHERE dni = ? AND id <> ?');
        $st->execute([$dni, $excluirId]);
        return $st->fetchColumn() !== false;
    }

    public function buscarPorCorreoExcluyendoDni(string $correo, string $dni): ?Usuario
    {
        $st = $this->pdo->prepare('SELECT * FROM usuarios WHERE correo = ? AND dni <> ?');
        $st->execute([$correo, $dni]);
        $r = $st->fetch();
        return $r ? Usuario::desdeFila($r) : null;
    }

    public function existeCorreo(string $correo, int $excluirId = 0): bool
    {
        $st = $this->pdo->prepare('SELECT id FROM usuarios WHERE correo = ? AND id <> ?');
        $st->execute([$correo, $excluirId]);
        return $st->fetchColumn() !== false;
    }

    public function crear(
        string $dni,
        string $nombres,
        string $apellidos,
        string $correo,
        string $rol,
        ?string $tipoLector,
        ?string $grado,
        ?string $seccion,
        ?string $periodo,
        string $claveHash,
        bool $debeCambiarClave = true,
    ): int {
        $st = $this->pdo->prepare(
            'INSERT INTO usuarios (dni, nombres, apellidos, correo, rol, tipo_lector, grado, seccion, periodo, clave_hash, debe_cambiar_clave)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $dni, $nombres, $apellidos, $correo, $rol, $tipoLector,
            $grado, $seccion, $periodo, $claveHash, $debeCambiarClave ? 1 : 0,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(
        int $id,
        string $dni,
        string $nombres,
        string $apellidos,
        string $correo,
        string $rol,
        ?string $tipoLector,
        ?string $grado,
        ?string $seccion,
    ): void {
        $st = $this->pdo->prepare(
            'UPDATE usuarios SET dni=?, nombres=?, apellidos=?, correo=?, rol=?, tipo_lector=?, grado=?, seccion=? WHERE id=?'
        );
        $st->execute([$dni, $nombres, $apellidos, $correo, $rol, $tipoLector, $grado, $seccion, $id]);
    }

    public function actualizarDesdePadron(
        int $id,
        string $nombres,
        string $apellidos,
        string $correo,
        string $tipoLector,
        ?string $grado,
        ?string $seccion,
        string $periodo,
    ): void {
        $st = $this->pdo->prepare(
            "UPDATE usuarios SET nombres=?, apellidos=?, correo=?, tipo_lector=?, grado=?, seccion=?, periodo=?, activo=1 WHERE id=? AND rol='lector'"
        );
        $st->execute([$nombres, $apellidos, $correo, $tipoLector, $grado, $seccion, $periodo, $id]);
    }

    public function actualizarPerfilPropio(int $id, string $rol, string $dni, string $nombres, string $apellidos): void
    {
        try {
            $st = $this->pdo->prepare(
                'UPDATE usuarios SET dni = ?, nombres = ?, apellidos = ? WHERE id = ? AND rol = ? AND activo = 1'
            );
            $st->execute([$dni, $nombres, $apellidos, $id, $rol]);
        } catch (\PDOException $ex) {
            if ((int)($ex->errorInfo[1] ?? 0) === 1062) {
                throw new ValidationException(['dni' => 'Ya existe un usuario con ese DNI.'], 'Ya existe un usuario con ese DNI.');
            }
            throw $ex;
        }
    }

    public function actualizarClave(int $id, string $claveHash, bool $debeCambiarClave, bool $limpiarBloqueo = false): void
    {
        if ($limpiarBloqueo) {
            $st = $this->pdo->prepare(
                'UPDATE usuarios SET clave_hash = ?, debe_cambiar_clave = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?'
            );
        } else {
            $st = $this->pdo->prepare(
                'UPDATE usuarios SET clave_hash = ?, debe_cambiar_clave = ? WHERE id = ?'
            );
        }
        $st->execute([$claveHash, $debeCambiarClave ? 1 : 0, $id]);
    }

    public function registrarIntentoFallido(int $id, int $intentos, ?string $bloqueadoHasta): void
    {
        $st = $this->pdo->prepare('UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?');
        $st->execute([$intentos, $bloqueadoHasta, $id]);
    }

    public function registrarAccesoExitoso(int $id, \DateTimeImmutable $ahora, ?string $nuevoHash = null): void
    {
        $st = $this->pdo->prepare(
            'UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = ? WHERE id = ?'
        );
        $st->execute([$ahora->format('Y-m-d H:i:s'), $id]);

        if ($nuevoHash !== null) {
            $st2 = $this->pdo->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?');
            $st2->execute([$nuevoHash, $id]);
        }
    }

    public function cambiarEstadoActivo(int $id, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?');
        $st->execute([$activo ? 1 : 0, $id]);
    }

    public function contarLectoresActivosAusentes(array $dnisPresentes): int
    {
        if ($dnisPresentes === []) {
            return 0;
        }
        $marcas = implode(',', array_fill(0, count($dnisPresentes), '?'));
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol = 'lector' AND activo = 1 AND dni NOT IN ($marcas)");
        $st->execute(array_values($dnisPresentes));
        return (int)$st->fetchColumn();
    }

    public function desactivarLectoresAusentes(array $dnisPresentes): int
    {
        if ($dnisPresentes === []) {
            return 0;
        }
        $marcas = implode(',', array_fill(0, count($dnisPresentes), '?'));
        $st = $this->pdo->prepare("UPDATE usuarios SET activo = 0 WHERE rol = 'lector' AND activo = 1 AND dni NOT IN ($marcas)");
        $st->execute(array_values($dnisPresentes));
        return $st->rowCount();
    }

    public function listarPaginado(string $texto, string $rol, string $estado, int $offset, int $limite): array
    {
        $where = ['1=1'];
        $params = [];
        if ($texto !== '') {
            $like = "%$texto%";
            $where[] = "(dni LIKE ? OR correo LIKE ? OR CONCAT(nombres,' ',apellidos) LIKE ?)";
            array_push($params, $like, $like, $like);
        }
        if ($rol !== '') {
            $where[] = 'rol = ?';
            $params[] = $rol;
        }
        if ($estado === '1' || $estado === '0') {
            $where[] = 'activo = ?';
            $params[] = (int)$estado;
        }

        $sql = 'FROM usuarios WHERE ' . implode(' AND ', $where);
        $stTotal = $this->pdo->prepare("SELECT COUNT(*) $sql");
        $stTotal->execute($params);
        $total = (int)$stTotal->fetchColumn();

        $st = $this->pdo->prepare(
            "SELECT * $sql ORDER BY FIELD(rol,'admin','bibliotecaria','auxiliar','lector'), apellidos LIMIT $limite OFFSET $offset"
        );
        $st->execute($params);
        $items = array_map(static fn(array $r): Usuario => Usuario::desdeFila($r), $st->fetchAll());

        return ['total' => $total, 'items' => $items];
    }

    public function buscarLectoresActivos(string $texto, int $limite = 10): array
    {
        $like = '%' . $texto . '%';
        $st = $this->pdo->prepare(
            "SELECT * FROM usuarios
             WHERE rol = 'lector' AND activo = 1
               AND (dni LIKE ? OR correo LIKE ? OR CONCAT(nombres, ' ', apellidos) LIKE ? OR CONCAT(apellidos, ' ', nombres) LIKE ?)
             ORDER BY apellidos LIMIT $limite"
        );
        $st->execute([$like, $like, $like, $like]);
        return array_map(static fn(array $r): Usuario => Usuario::desdeFila($r), $st->fetchAll());
    }

    public function buscarEstudiantesActivos(string $texto, int $limite = 10): array
    {
        $like = '%' . $texto . '%';
        $st = $this->pdo->prepare(
            "SELECT * FROM usuarios
             WHERE rol = 'lector' AND tipo_lector = 'estudiante' AND activo = 1
               AND (dni LIKE ? OR correo LIKE ? OR CONCAT(nombres, ' ', apellidos) LIKE ? OR CONCAT(apellidos, ' ', nombres) LIKE ?)
             ORDER BY apellidos LIMIT $limite"
        );
        $st->execute([$like, $like, $like, $like]);
        return array_map(static fn(array $r): Usuario => Usuario::desdeFila($r), $st->fetchAll());
    }

    public function contarActivosPorRol(): array
    {
        $st = $this->pdo->query('SELECT rol, COUNT(*) AS n FROM usuarios WHERE activo = 1 GROUP BY rol');
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[(string)$r['rol']] = (int)$r['n'];
        }
        return $out;
    }
}
