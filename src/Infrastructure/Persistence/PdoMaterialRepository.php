<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;

final class PdoMaterialRepository implements MaterialRepositoryInterface
{
    public const SQL_BASE = "SELECT m.*, t.nombre AS tipo_nombre,
        COALESCE(p.prestados, 0) AS prestados,
        GREATEST(m.cantidad_total - m.cantidad_deteriorada - m.cantidad_perdida - COALESCE(p.prestados, 0), 0) AS disponibles
        FROM materiales m
        LEFT JOIN tipos_material t ON t.id = m.tipo_material_id
        LEFT JOIN (SELECT material_id, COUNT(*) AS prestados FROM prestamos WHERE estado = 'activo' GROUP BY material_id) p
            ON p.material_id = m.id";

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function buscarPorId(int $id): ?Material
    {
        $st = $this->pdo->prepare(self::SQL_BASE . ' WHERE m.id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? Material::desdeFila($r) : null;
    }

    public function bloquearParaActualizacion(int $id): ?Material
    {
        $st = $this->pdo->prepare('SELECT id FROM materiales WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        if ($st->fetchColumn() === false) {
            return null;
        }
        return $this->buscarPorId($id);
    }

    public function buscarPorCodigo(string $codigo, int $excluirId = 0): ?array
    {
        $st = $this->pdo->prepare('SELECT id, titulo FROM materiales WHERE codigo = ? AND id <> ?');
        $st->execute([$codigo, $excluirId]);
        $r = $st->fetch();
        return $r ? ['id' => (int)$r['id'], 'titulo' => (string)$r['titulo']] : null;
    }

    public function buscarEquivalente(string $titulo, ?string $autor, ?string $editorial, ?int $anio): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT id, codigo, titulo FROM materiales
             WHERE LOWER(titulo) = LOWER(?) AND LOWER(COALESCE(autor,'')) = LOWER(?)
               AND LOWER(COALESCE(editorial,'')) = LOWER(?) AND COALESCE(anio,0) = ?"
        );
        $st->execute([$titulo, (string)$autor, (string)$editorial, (int)$anio]);
        $r = $st->fetch();
        return $r ? ['id' => (int)$r['id'], 'codigo' => (string)$r['codigo'], 'titulo' => (string)$r['titulo']] : null;
    }

    public function crear(array $datos, int $creadoPor): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO materiales (codigo, titulo, autor, editorial, anio, area, nivel, tema, descripcion, tipo_material_id,
             cantidad_total, ubicacion, creado_por) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $datos['codigo'],
            $datos['titulo'],
            $datos['autor'],
            $datos['editorial'],
            $datos['anio'],
            $datos['area'],
            $datos['nivel'],
            $datos['tema'],
            $datos['descripcion'],
            $datos['tipo_material_id'],
            $datos['cantidad_total'],
            $datos['ubicacion'],
            $creadoPor,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $st = $this->pdo->prepare(
            'UPDATE materiales SET codigo=?, titulo=?, autor=?, editorial=?, anio=?, area=?, nivel=?, tema=?, descripcion=?,
             tipo_material_id=?, cantidad_total=?, ubicacion=?, activo=? WHERE id=?'
        );
        $st->execute([
            $datos['codigo'],
            $datos['titulo'],
            $datos['autor'],
            $datos['editorial'],
            $datos['anio'],
            $datos['area'],
            $datos['nivel'],
            $datos['tema'],
            $datos['descripcion'],
            $datos['tipo_material_id'],
            $datos['cantidad_total'],
            $datos['ubicacion'],
            $datos['activo'],
            $id,
        ]);
    }

    public function cambiarActivo(int $id, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE materiales SET activo = ? WHERE id = ?');
        $st->execute([$activo ? 1 : 0, $id]);
    }

    public function ajustarContadores(int $id, int $deltaTotal, int $deltaDeteriorada, int $deltaPerdida): void
    {
        $st = $this->pdo->prepare(
            'UPDATE materiales SET cantidad_total = cantidad_total + ?, cantidad_deteriorada = cantidad_deteriorada + ?, cantidad_perdida = cantidad_perdida + ? WHERE id = ?'
        );
        $st->execute([$deltaTotal, $deltaDeteriorada, $deltaPerdida, $id]);
    }

    public function incrementarDeteriorada(int $id, int $cantidad = 1): void
    {
        $st = $this->pdo->prepare('UPDATE materiales SET cantidad_deteriorada = cantidad_deteriorada + ? WHERE id = ?');
        $st->execute([$cantidad, $id]);
    }

    public function incrementarPerdida(int $id, int $cantidad = 1): void
    {
        $st = $this->pdo->prepare('UPDATE materiales SET cantidad_perdida = cantidad_perdida + ? WHERE id = ?');
        $st->execute([$cantidad, $id]);
    }

    public function decrementarPerdida(int $id, int $cantidad = 1): void
    {
        $st = $this->pdo->prepare('UPDATE materiales SET cantidad_perdida = GREATEST(cantidad_perdida - ?, 0) WHERE id = ?');
        $st->execute([$cantidad, $id]);
    }

    public function buscarPaginado(
        string $texto,
        string $campo,
        string $area,
        string $nivel,
        bool $soloDisponibles,
        bool $incluirInactivos,
        int $offset,
        int $limite,
    ): array {
        $where = [];
        $params = [];
        if (!$incluirInactivos) {
            $where[] = 'm.activo = 1';
        }
        if ($texto !== '') {
            $like = '%' . $texto . '%';
            $columnasValidas = ['titulo', 'autor', 'tema', 'area', 'nivel', 'codigo'];
            if ($campo === 'todos' || !in_array($campo, $columnasValidas, true)) {
                $where[] = '(m.titulo LIKE ? OR m.autor LIKE ? OR m.tema LIKE ? OR m.area LIKE ? OR m.nivel LIKE ? OR m.codigo LIKE ? OR m.editorial LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like, $like, $like);
            } else {
                $where[] = "m.$campo LIKE ?";
                $params[] = $like;
            }
        }
        if ($area !== '') {
            $where[] = 'm.area = ?';
            $params[] = $area;
        }
        if ($nivel !== '') {
            $where[] = 'm.nivel = ?';
            $params[] = $nivel;
        }

        $base = 'SELECT * FROM (' . self::SQL_BASE . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ') x';
        if ($soloDisponibles) {
            $base .= ' WHERE x.disponibles > 0';
        }

        $stTotal = $this->pdo->prepare("SELECT COUNT(*) FROM ($base) c");
        $stTotal->execute($params);
        $total = (int)$stTotal->fetchColumn();

        $st = $this->pdo->prepare("$base ORDER BY x.titulo LIMIT $limite OFFSET $offset");
        $st->execute($params);
        $items = array_map(static fn(array $r): Material => Material::desdeFila($r), $st->fetchAll());

        return ['total' => $total, 'items' => $items];
    }

    public function buscarActivosParaCirculacion(string $texto, int $limite = 10): array
    {
        $like = '%' . $texto . '%';
        $st = $this->pdo->prepare(
            'SELECT * FROM (' . self::SQL_BASE . ' WHERE m.activo = 1 AND (m.codigo LIKE ? OR m.titulo LIKE ? OR m.autor LIKE ?)) x ORDER BY x.titulo LIMIT ' . $limite
        );
        $st->execute([$like, $like, $like]);
        return array_map(static fn(array $r): Material => Material::desdeFila($r), $st->fetchAll());
    }

    public function valoresDistintos(string $campo): array
    {
        if (!in_array($campo, ['area', 'nivel'], true)) {
            return [];
        }
        $st = $this->pdo->query("SELECT DISTINCT $campo AS v FROM materiales WHERE $campo IS NOT NULL AND $campo <> '' ORDER BY $campo");
        return array_values(array_map('strval', array_column($st->fetchAll(), 'v')));
    }
}
