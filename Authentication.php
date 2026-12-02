<?php
declare(strict_types=1);

class Authentication
{
    public const OK = 'ok';
    public const INVALID = 'invalid';
    public const UNVERIFIED = 'unverified';
    public const BANNED = 'banned';

    public const IDLE_TIMEOUT = 1800;
    public const ABSOLUTE_TIMEOUT = 28800;

    private const DUMMY_HASH = '$2y$10$ZDz2E8TVF1V39QeLoFR1zOzhn/jt.zVnI8HS7LkWFGbEPefi9bvzG';

    private DatabaseTable $users;
    private ?array $cachedUser = null;
    private bool $loaded = false;

    public function __construct(DatabaseTable $users)
    {
        $this->users = $users;
    }

    public function login(string $email, string $password): string
    {
        $user = $this->users->find('email', strtolower(trim($email)))[0] ?? null;

        if ($user === null || empty($user['password'])) {
            password_verify($password, self::DUMMY_HASH);
            return self::INVALID;
        }
        if (!password_verify($password, $user['password'])) {
            return self::INVALID;
        }
        if ((int) $user['is_banned'] === 1) {
            return self::BANNED;
        }
        if ($user['email_verified_at'] === null) {
            return self::UNVERIFIED;
        }

        session_regenerate_id(true);
        $_SESSION['userId'] = (int) $user['id'];
        $_SESSION['userVersion'] = (int) $user['session_version'];
        $_SESSION['loginTime'] = time();
        $_SESSION['lastActivity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $this->loaded = false;
        return self::OK;
    }

    public function isLoggedIn(): bool
    {
        return $this->getUser() !== null;
    }

    public function isAdmin(): bool
    {
        $user = $this->getUser();
        return $user !== null && $user['role'] === 'admin';
    }

    public function getUser(): ?array
    {
        if ($this->loaded) {
            return $this->cachedUser;
        }
        $this->loaded = true;
        $this->cachedUser = null;

        $id = $_SESSION['userId'] ?? null;
        if (!is_int($id)) {
            return null;
        }

        $now = time();
        if ($now - (int) ($_SESSION['lastActivity'] ?? 0) > self::IDLE_TIMEOUT
            || $now - (int) ($_SESSION['loginTime'] ?? 0) > self::ABSOLUTE_TIMEOUT) {
            $this->expireSession();
            return null;
        }
        $_SESSION['lastActivity'] = $now;

        $user = $this->users->findById($id);
        $valid = $user !== null
            && !empty($user['password'])
            && (int) $user['is_banned'] === 0
            && $user['email_verified_at'] !== null
            && (int) $user['session_version'] === (int) ($_SESSION['userVersion'] ?? -1);

        if (!$valid) {
            unset($_SESSION['userId'], $_SESSION['userVersion']);
            return null;
        }

        unset($user['password']);
        $this->cachedUser = $user;
        return $user;
    }

    public function requireUser(): array
    {
        $user = $this->getUser();
        if ($user === null) {
            throw new HttpError(401, 'Please log in to continue.');
        }
        return $user;
    }

    public function requireAdmin(): array
    {
        $user = $this->requireUser();
        if ($user['role'] !== 'admin') {
            throw new HttpError(403, 'This page is only available to administrators.');
        }
        return $user;
    }

    private function expireSession(): void
    {
        unset($_SESSION['userId'], $_SESSION['userVersion'], $_SESSION['loginTime'], $_SESSION['lastActivity']);
        session_regenerate_id(true);
        flash('Your session has expired. Please log in again.');
        $this->cachedUser = null;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->loaded = false;
        $this->cachedUser = null;
    }
}
