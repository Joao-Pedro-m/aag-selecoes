<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Support\Auth;
use PDO;

final class AuditService
{
    /**
     * RNF03: Registra trilha de auditoria para ações críticas (gabarito, correção, recursos, consolidação).
     */
    public static function log(string $acao, string $entidade, string $detalhes, ?string $perfilOverride = null, ?PDO $pdo = null): void
    {
        $pdo ??= Connection::get();
        $perfil = $perfilOverride ?? Auth::currentProfileLabel();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $pdo->prepare(
            'INSERT INTO auditoria (perfil, acao, entidade, detalhes, ip, criado_em)
             VALUES (:perfil, :acao, :entidade, :detalhes, :ip, :criado_em)'
        );

        $stmt->execute([
            ':perfil' => $perfil,
            ':acao' => $acao,
            ':entidade' => $entidade,
            ':detalhes' => $detalhes,
            ':ip' => $ip,
            ':criado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function latest(int $limit = 30): array
    {
        $pdo = Connection::get();
        $stmt = $pdo->prepare('SELECT * FROM auditoria ORDER BY id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
