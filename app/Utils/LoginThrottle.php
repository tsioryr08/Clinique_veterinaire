<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Limite les essais de connexion : au-delà de MAX_PER_EMAIL échecs sur la même adresse
 * (ou MAX_PER_IP échecs depuis la même IP) pendant WINDOW secondes, les connexions sont bloquées.
 * Le blocage s'applique de la même façon que le compte existe ou non (aucune fuite d'information).
 */
class LoginThrottle
{
    public const WINDOW = 900;      // 15 minutes
    public const MAX_PER_EMAIL = 5;
    public const MAX_PER_IP = 20;

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** Retourne le nombre de secondes à attendre, ou 0 si la connexion est autorisée. */
    public function secondsLeft(string $email, string $ip): int
    {
        $since = time() - self::WINDOW;
        $left = 0;

        $left = max($left, $this->wait('email = ?', $email, self::MAX_PER_EMAIL, $since));
        $left = max($left, $this->wait('ip = ?', $ip, self::MAX_PER_IP, $since));
        return $left;
    }

    public function recordFailure(string $email, string $ip): void
    {
        $this->db->insert('login_attempts', [
            'email' => $email,
            'ip' => $ip,
            'attempted_at' => time(),
        ]);
        // Ménage : on ne garde pas plus d'une journée d'historique.
        $this->db->runQuery('DELETE FROM login_attempts WHERE attempted_at < ?', [time() - 86400]);
    }

    public function clear(string $email): void
    {
        $this->db->runQuery('DELETE FROM login_attempts WHERE email = ?', [$email]);
    }

    private function wait(string $where, string $value, int $max, int $since): int
    {
        $row = $this->db->fetchRow(
            "SELECT COUNT(*) AS n, MIN(attempted_at) AS oldest FROM login_attempts WHERE $where AND attempted_at > ?",
            [$value, $since]
        );
        if ($row === null || (int) $row['n'] < $max) {
            return 0;
        }
        return max(1, (int) $row['oldest'] + self::WINDOW - time());
    }
}
