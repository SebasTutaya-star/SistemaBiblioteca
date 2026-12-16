<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Cuentas\Entity\TokenRecuperacion;
use Biblioteca\Domain\Cuentas\Repository\RecuperacionClaveRepositoryInterface;

final class PdoRecuperacionClaveRepository implements RecuperacionClaveRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function invalidarActivosDeUsuario(int $usuarioId): void
    {
        $st = $this->pdo->prepare('UPDATE recuperacion_clave SET usado = 1 WHERE usuario_id = ? AND usado = 0');
        $st->execute([$usuarioId]);
    }

    public function crear(int $usuarioId, string $tokenHash, string $expiraEn): void
    {
        $st = $this->pdo->prepare('INSERT INTO recuperacion_clave (usuario_id, token_hash, expira_en) VALUES (?, ?, ?)');
        $st->execute([$usuarioId, $tokenHash, $expiraEn]);
    }

    public function buscarVigentePorHash(string $tokenHash, string $ahoraSql): ?TokenRecuperacion
    {
        $st = $this->pdo->prepare(
            'SELECT r.id, r.usuario_id, r.token_hash, r.expira_en, r.usado, u.dni
             FROM recuperacion_clave r JOIN usuarios u ON u.id = r.usuario_id
             WHERE r.token_hash = ? AND r.usado = 0 AND r.expira_en > ? AND u.activo = 1'
        );
        $st->execute([$tokenHash, $ahoraSql]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        return new TokenRecuperacion(
            id: (int)$r['id'],
            usuarioId: (int)$r['usuario_id'],
            usuarioDni: (string)$r['dni'],
            tokenHash: (string)$r['token_hash'],
            expiraEn: (string)$r['expira_en'],
            usado: (bool)$r['usado'],
        );
    }

    public function marcarUsado(int $id): void
    {
        $st = $this->pdo->prepare('UPDATE recuperacion_clave SET usado = 1 WHERE id = ?');
        $st->execute([$id]);
    }
}
