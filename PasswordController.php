<?php
declare(strict_types=1);

class PasswordController
{
    private const TOKEN_MINUTES = 30;
    private const REQUEST_INTERVAL_SECONDS = 120;

    private DatabaseTable $authorsTable;
    private DatabaseTable $resetsTable;
    private Mailer $mailer;

    public function __construct(DatabaseTable $authorsTable, DatabaseTable $resetsTable, Mailer $mailer)
    {
        $this->authorsTable = $authorsTable;
        $this->resetsTable = $resetsTable;
        $this->mailer = $mailer;
    }

    public function forgotForm(): array
    {
        return page('Forgotten password', 'forgotpassword.html.php', ['error' => null, 'email' => '']);
    }

    public function forgotSubmit(): array
    {
        requirePost();
        $email = strtolower(postText('email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            http_response_code(422);
            return page('Forgotten password', 'forgotpassword.html.php', [
                'error' => 'Please enter a valid email address.',
                'email' => $email,
            ]);
        }

        $author = $this->authorsTable->find('email', $email)[0] ?? null;

        if ($author !== null && !empty($author['password']) && (int) $author['is_banned'] === 0
            && !$this->requestedRecently((int) $author['id'])) {
            $token = bin2hex(random_bytes(32));

            $this->resetsTable->save([
                'authorid' => (int) $author['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_MINUTES * 60),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $link = absoluteUrl(url('password', 'resetForm', ['token' => $token]));
            $this->mailer->send(
                $author['email'],
                'Reset your Internet Joke Database password',
                "Hello " . $author['name'] . ",\r\n\r\n"
                . "A password reset was requested for your Internet Joke Database account.\r\n"
                . "Open this link within " . self::TOKEN_MINUTES . " minutes to choose a new password:\r\n\r\n"
                . $link . "\r\n\r\n"
                . "If you did not ask for this, you can ignore this email; your password will not change."
            );
        }

        flash('If an account exists for that email address, a password reset link has been sent to it.');
        redirect(url('login', 'loginForm'));
        return [];
    }

    public function resetForm(): array
    {
        $token = emailToken($_GET['token'] ?? null);
        $this->findValidReset($token);

        return page('Choose a new password', 'resetpassword.html.php', ['token' => $token, 'errors' => []]);
    }

    public function resetSubmit(): array
    {
        requirePost();
        $token = emailToken($_POST['token'] ?? null);
        $reset = $this->findValidReset($token);

        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        if (!is_string($password) || !is_string($confirm)) {
            throw new HttpError(400, 'Invalid form data.');
        }

        $errors = AuthorController::validatePassword($password, $confirm);
        if ($errors !== []) {
            http_response_code(422);
            return page('Choose a new password', 'resetpassword.html.php', ['token' => $token, 'errors' => $errors]);
        }

        $author = $this->authorsTable->findById((int) $reset['authorid']);
        if ($author === null) {
            throw new HttpError(400, 'This reset link is invalid or has expired.');
        }

        $update = [
            'id' => (int) $author['id'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'session_version' => (int) $author['session_version'] + 1,
        ];

        if ($author['email_verified_at'] === null) {
            $update['email_verified_at'] = date('Y-m-d H:i:s');
        }
        $this->authorsTable->save($update);

        foreach ($this->resetsTable->find('authorid', (int) $author['id']) as $row) {
            $this->resetsTable->delete((int) $row['id']);
        }

        flash('Your password has been changed. Please log in with your new password.');
        redirect(url('login', 'loginForm'));
        return [];
    }

    private function findValidReset(string $token): array
    {
        $reset = $this->resetsTable->find('token_hash', hash('sha256', $token))[0] ?? null;
        if ($reset === null || strtotime((string) $reset['expires_at']) < time()) {
            throw new HttpError(400, 'This reset link is invalid or has expired. Please request a new one.');
        }
        return $reset;
    }

    private function requestedRecently(int $authorId): bool
    {
        $rows = $this->resetsTable->find('authorid', $authorId, 'created_at DESC', 1);
        return $rows !== [] && strtotime((string) $rows[0]['created_at']) > time() - self::REQUEST_INTERVAL_SECONDS;
    }
}
