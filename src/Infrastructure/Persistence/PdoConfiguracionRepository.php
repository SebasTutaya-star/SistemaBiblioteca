<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;

final class PdoConfiguracionRepository implements ConfiguracionRepositoryInterface
{
    /** @var array<string, string>|null */
    private ?array $cache = null;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function obtener(string $clave, ?string $defecto = null): ?string
    {
        $todo = $this->obtenerTodo();
        return $todo[$clave] ?? $defecto;
    }

    public function obtenerTodo(): array
    {
        if ($this->cache === null) {
            $this->cache = [];
            $st = $this->pdo->query('SELECT clave, valor FROM configuracion');
            foreach ($st->fetchAll() as $r) {
                $this->cache[(string)$r['clave']] = (string)$r['valor'];
            }
        }
        return $this->cache;
    }

    public function obtenerReglas(): ReglasPrestamoConfig
    {
        return ReglasPrestamoConfig::desdeMapa($this->obtenerTodo());
    }

    public function guardar(string $clave, string $valor): void
    {
        $st = $this->pdo->prepare('UPDATE configuracion SET valor = ? WHERE clave = ?');
        $st->execute([$valor, $clave]);
        if ($this->cache !== null) {
            $this->cache[$clave] = $valor;
        }
    }

    public function guardarVarios(array $pares): void
    {
        $st = $this->pdo->prepare('UPDATE configuracion SET valor = ? WHERE clave = ?');
        foreach ($pares as $clave => $valor) {
            $st->execute([$valor, $clave]);
            if ($this->cache !== null) {
                $this->cache[$clave] = $valor;
            }
        }
    }
}
