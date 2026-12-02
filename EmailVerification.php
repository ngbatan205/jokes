<?php
declare(strict_types=1);

class EmailVerification
{
    private const TOKEN_HOURS = 24;
    private const RESEND_INTERVAL_SECONDS = 120;

    private DatabaseTable $authorsTable;
    private DatabaseTable $tokensTable;
    private Mailer $mailer;

    public function __construct(DatabaseTable $authorsTable, DatabaseTable $tokensTable, Mailer $mailer)
    {
        $this->authorsTable = $authorsTable;
        $this->tokensTable = $tokensTable;
        $this->mailer = $mailer;
    }

    public function send(array $author): bool
    {
        $authorId = (int) $author['id'];
        if ($this->sentRecently($authorId)) {
            return false;
        }

        $this->deleteTokens($authorId);

        $token = bin2hex(random_bytes(32));
        $this->tokensTable->save([
            'authorid' => $authorId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_HOURS * 3600),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $link = absoluteUrl(url('author', 'verify', ['token' => $token]));

        return $this->mailer->send(
            $author['email'],
            'Confirm your Internet Joke Database account',
            "Hello " . $author['name'] . ",\r\n\r\n"
            . "Thank you for registering with the Internet Joke Database.\r\n"
            . "Please confirm your email address by opening this link within " . self::TOKEN_HOURS . " hours:\r\n\r\n"
            . $link . "\r\n\r\n"
            . "If you did not create this account, you can ignore this email."
        );
    }

    public function verify(string $token): ?array
    {
        $row = $this->tokensTable->find('token_hash', hash('sha256', $token))[0] ?? null;
        if ($row === null || strtotime((string) $row['expires_at']) < time()) {
            return null;
        }

        $author = $this->authorsTable->findById((int) $row['authorid']);
        if ($author === null) {
            return null;
        }

        if ($author['email_verified_at'] === null) {
            $this->authorsTable->save([
                'id' => (int) $author['id'],
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->deleteTokens((int) $author['id']);

        return $author;
    }

    private function sentRecently(int $authorId): bool
    {
        $rows = $this->tokensTable->find('authorid', $authorId, 'created_at DESC', 1);
        return $rows !== [] && strtotime((string) $rows[0]['created_at']) > time() - self::RESEND_INTERVAL_SECONDS;
    }

    private function deleteTokens(int $authorId): void
    {
        foreach ($this->tokensTable->find('authorid', $authorId) as $row) {
            $this->tokensTable->delete((int) $row['id']);
        }
    }
}
