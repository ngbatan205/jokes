<?php
declare(strict_types=1);

class LoginThrottle extends DatabaseTable
{
    public const WINDOW_MINUTES = 15;
    public const MAX_PER_EMAIL = 5;
    public const MAX_PER_IP = 30;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'login_attempt', 'id');
    }

    public function isBlocked(string $email, string $ip): bool
    {
        $since = $this->windowStart();

        return $this->failuresSince('email', $this->normalise($email), $since) >= self::MAX_PER_EMAIL
            || $this->failuresSince('ip', $ip, $since) >= self::MAX_PER_IP;
    }

    public function recordFailure(string $email, string $ip): void
    {
        $this->save([
            'email' => mb_substr($this->normalise($email), 0, 255),
            'ip' => mb_substr($ip, 0, 45),
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);

        $this->query(
            'DELETE FROM `login_attempt` WHERE attempted_at < :old',
            ['old' => date('Y-m-d H:i:s', time() - 86400)]
        );
    }

    public function clear(string $email): void
    {
        $this->query('DELETE FROM `login_attempt` WHERE email = :email', ['email' => $this->normalise($email)]);
    }

    private function failuresSince(string $column, string $value, string $since): int
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM `login_attempt` WHERE ' . $this->identifier($column) . ' = :value AND attempted_at >= :since',
            ['value' => $value, 'since' => $since]
        )->fetchColumn();
    }

    private function windowStart(): string
    {
        return date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
    }

    private function normalise(string $email): string
    {
        return strtolower(trim($email));
    }
}
