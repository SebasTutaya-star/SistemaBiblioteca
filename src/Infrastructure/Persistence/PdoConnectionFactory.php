<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Infrastructure\Config\AppConfig;

final class PdoConnectionFactory
{
    public static function crear(AppConfig $config): \PDO
    {
        $db = $config->db();
        $dsn = "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4";
        try {
            $pdo = new \PDO($dsn, $db['user'], $db['pass'], [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec("SET time_zone = '-05:00'");
            return $pdo;
        } catch (\PDOException $e) {
            $detalle = $config->debug() ? ' Detalle: ' . $e->getMessage() : '';
            throw new \RuntimeException('No se pudo conectar con la base de datos. Revise config/config.php.' . $detalle, 0, $e);
        }
    }
}
