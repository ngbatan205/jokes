<?php
declare(strict_types=1);

class AuthorController
{
    private const PER_PAGE = 15;

    private DatabaseTable $authorsTable;
    private DatabaseTable $jokesTable;
    private Authentication $authentication;
    private EmailVerification $emailVerification;

    public function __construct(
        DatabaseTable $authorsTable,
        DatabaseTable $jokesTable,
        Authentication $authentication,
        EmailVerification $emailVerification
    ) {
        $this->authorsTable = $authorsTable;
        $this->jokesTable = $jokesTable;
        $this->authentication = $authentication;
        $this->emailVerification = $emailVerification;
    }

    public function registrationForm(): array
    {
        return page('Register an account', 'register.html.php', [
            'errors' => [],
            'author' => ['name' => '', 'email' => ''],
        ]);
    }

    public function registrationFormSubmit(): array
    {
        requirePost();

        $author = postGroup('author');
        $name = trim($author['name'] ?? '');
        $email = strtolower(trim($author['email'] ?? ''));
        $password = $author['password'] ?? '';

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name cannot be blank.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }

        if ($email === '') {
            $errors['email'] = 'Email cannot be blank.';
        } elseif (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->authorsTable->total('email', $email) > 0) {
            $errors['email'] = 'That email address is already registered.';
        }

        $errors += self::validatePassword($password);

        if ($errors === []) {
            try {
                $id = $this->authorsTable->save([
                    'name' => $name,
                    'email' => $email,

                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $this->emailVerification->send(['id' => $id, 'name' => $name, 'email' => $email]);
                redirect(url('author', 'success'));
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
                $errors['email'] = 'That email address is already registered.';
            }
        }

        http_response_code(422);
        return page('Register an account', 'register.html.php', [
            'errors' => $errors,
            'author' => ['name' => $name, 'email' => $email],
        ]);
    }

    public function success(): array
    {
        return page('Check your email', 'registersuccess.html.php');
    }

    public function verify(): array
    {
        $author = $this->emailVerification->verify(emailToken($_GET['token'] ?? null));
        if ($author === null) {
            throw new HttpError(400, 'This confirmation link is invalid or has expired. Please request a new one.');
        }

        flash('Thank you, your email address has been confirmed. You can now log in.');
        redirect(url('login', 'loginForm'));
        return [];
    }

    public function resendForm(): array
    {
        return page('Resend confirmation email', 'resendverification.html.php', ['error' => null, 'email' => '']);
    }

    public function resendSubmit(): array
    {
        requirePost();
        $email = strtolower(postText('email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            http_response_code(422);
            return page('Resend confirmation email', 'resendverification.html.php', [
                'error' => 'Please enter a valid email address.',
                'email' => $email,
            ]);
        }

        $author = $this->authorsTable->find('email', $email)[0] ?? null;
        if ($author !== null && !empty($author['password']) && $author['email_verified_at'] === null) {
            $this->emailVerification->send($author);
        }

        flash('If that account is waiting for confirmation, a new confirmation link has been sent to it.');
        redirect(url('login', 'loginForm'));
        return [];
    }

    public function list(): array
    {
        $admin = $this->authentication->requireAdmin();

        $search = $_GET['search'] ?? '';
        if (!is_string($search) || mb_strlen($search) > 100) {
            throw new HttpError(400, 'The search text is too long.');
        }
        $search = trim($search);

        $total = $this->authorsTable->totalWhere([], 'email', $search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $currentPage = min(isset($_GET['page']) ? positiveInt($_GET['page'], 'page number') : 1, $totalPages);
        $offset = ($currentPage - 1) * self::PER_PAGE;

        $authors = [];
        foreach ($this->authorsTable->findWhere([], 'email', $search, 'name ASC', self::PER_PAGE, $offset) as $author) {
            $authors[] = [
                'id' => (int) $author['id'],
                'name' => $author['name'],
                'email' => $author['email'],
                'role' => $author['role'],
                'is_banned' => (int) $author['is_banned'] === 1,
                'has_password' => !empty($author['password']),
                'is_verified' => $author['email_verified_at'] !== null,
                'jokes' => $this->jokesTable->total('authorid', (int) $author['id']),
            ];
        }

        return page('Manage authors', 'admin_authors.html.php', [
            'authors' => $authors,
            'total' => $total,
            'search' => $search,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'adminId' => (int) $admin['id'],
        ]);
    }

    public function edit(): array
    {
        $admin = $this->authentication->requireAdmin();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requirePost();
            $author = $this->findAuthor(positiveInt($_POST['id'] ?? null));

            $name = postText('name');
            $email = strtolower(postText('email'));
            $role = postText('role');

            if ($name === '') {
                $errors['name'] = 'Name cannot be blank.';
            } elseif (mb_strlen($name) > 100) {
                $errors['name'] = 'Name must be 100 characters or fewer.';
            }
            if (strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Please enter a valid email address.';
            } else {
                $owner = $this->authorsTable->find('email', $email)[0] ?? null;
                if ($owner !== null && (int) $owner['id'] !== (int) $author['id']) {
                    $errors['email'] = 'That email address is already registered.';
                }
            }
            if (!in_array($role, ['author', 'admin'], true)) {
                $errors['role'] = 'Please choose a valid role.';
            } elseif ((int) $author['id'] === (int) $admin['id'] && $role !== 'admin') {
                $errors['role'] = 'You cannot remove your own administrator role.';
            }

            if ($errors === []) {
                $this->authorsTable->save([
                    'id' => (int) $author['id'],
                    'name' => $name,
                    'email' => $email,
                    'role' => $role,
                ]);
                flash('The author account has been updated.');
                redirect(url('author', 'list'));
            }

            http_response_code(422);
            $author = array_merge($author, ['name' => $name, 'email' => $email, 'role' => $role]);
        } else {
            $author = $this->findAuthor(positiveInt($_GET['id'] ?? null));
        }

        unset($author['password']);
        return page('Edit author', 'admin_editauthor.html.php', [
            'author' => $author,
            'errors' => $errors,
            'isSelf' => (int) $author['id'] === (int) $admin['id'],
        ]);
    }

    public function ban(): array
    {
        $admin = $this->authentication->requireAdmin();
        requirePost();

        $author = $this->findAuthor(positiveInt($_POST['id'] ?? null));
        if ((int) $author['id'] === (int) $admin['id']) {
            throw new HttpError(403, 'You cannot block your own account.');
        }

        $banned = (int) $author['is_banned'] === 1 ? 0 : 1;
        $this->authorsTable->save(['id' => (int) $author['id'], 'is_banned' => $banned]);

        flash($author['name'] . ($banned ? ' has been blocked.' : ' has been unblocked.'));
        redirect(url('author', 'list'));
        return [];
    }

    public function delete(): array
    {
        $admin = $this->authentication->requireAdmin();
        requirePost();

        $author = $this->findAuthor(positiveInt($_POST['id'] ?? null));
        if ((int) $author['id'] === (int) $admin['id']) {
            throw new HttpError(403, 'You cannot delete your own account.');
        }

        $this->authorsTable->delete((int) $author['id']);
        flash($author['name'] . ' and their jokes have been deleted.');
        redirect(url('author', 'list'));
        return [];
    }

    public static function validatePassword(string $password, ?string $confirm = null): array
    {
        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password must be 72 characters or fewer.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Password must contain at least one letter and one number.';
        }
        if ($confirm !== null && $password !== $confirm) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }
        return $errors;
    }

    private function findAuthor(int $id): array
    {
        $author = $this->authorsTable->findById($id);
        if ($author === null) {
            throw new HttpError(404, 'That author could not be found.');
        }
        return $author;
    }
}
