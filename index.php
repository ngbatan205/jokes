<?php
declare(strict_types=1);

date_default_timezone_set('Europe/London');

$cookiePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
session_name('COMP1842JOKES');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
    . "font-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'; object-src 'none'");

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/classes/DatabaseTable.php';
require __DIR__ . '/classes/Authentication.php';
require __DIR__ . '/classes/LoginThrottle.php';
require __DIR__ . '/classes/Mailer.php';
require __DIR__ . '/classes/EmailVerification.php';
require __DIR__ . '/controllers/JokeController.php';
require __DIR__ . '/controllers/AuthorController.php';
require __DIR__ . '/controllers/Login.php';
require __DIR__ . '/controllers/PasswordController.php';
require __DIR__ . '/controllers/CategoryController.php';
require __DIR__ . '/controllers/AdminController.php';

$routes = [
    'joke' => [
        'home' => ['GET'],
        'list' => ['GET'],
        'edit' => ['GET', 'POST'],
        'delete' => ['POST'],
    ],
    'author' => [
        'registrationForm' => ['GET'],
        'registrationFormSubmit' => ['POST'],
        'success' => ['GET'],
        'verify' => ['GET'],
        'resendForm' => ['GET'],
        'resendSubmit' => ['POST'],
        'list' => ['GET'],
        'edit' => ['GET', 'POST'],
        'ban' => ['POST'],
        'delete' => ['POST'],
    ],
    'login' => [
        'loginForm' => ['GET'],
        'loginSubmit' => ['POST'],
        'logout' => ['POST'],
    ],
    'password' => [
        'forgotForm' => ['GET'],
        'forgotSubmit' => ['POST'],
        'resetForm' => ['GET'],
        'resetSubmit' => ['POST'],
    ],
    'category' => [
        'list' => ['GET'],
        'edit' => ['GET', 'POST'],
        'delete' => ['POST'],
    ],
    'admin' => [
        'dashboard' => ['GET'],
    ],
];

$user = null;

try {
    $controllerName = $_GET['controller'] ?? 'joke';
    $action = $_GET['action'] ?? 'home';

    if (isset($_GET['notfound']) || !is_string($controllerName) || !is_string($action) || !isset($routes[$controllerName][$action])) {
        throw new HttpError(404, 'The page you requested does not exist.');
    }

    $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $routes[$controllerName][$action], true)) {
        header('Allow: ' . implode(', ', $routes[$controllerName][$action]));
        throw new HttpError(405, 'This page does not accept that request method.');
    }

    require __DIR__ . '/includes/DatabaseConnection.php';

    $jokesTable = new DatabaseTable($pdo, 'joke', 'id');
    $authorsTable = new DatabaseTable($pdo, 'author', 'id');
    $categoriesTable = new DatabaseTable($pdo, 'category', 'id');
    $verificationsTable = new DatabaseTable($pdo, 'email_verification', 'id');
    $resetsTable = new DatabaseTable($pdo, 'password_reset', 'id');

    $authentication = new Authentication($authorsTable);
    $mailer = new Mailer(__DIR__ . '/storage/mail');
    $emailVerification = new EmailVerification($authorsTable, $verificationsTable, $mailer);

    $controllers = [
        'joke' => new JokeController($jokesTable, $authorsTable, $categoriesTable, $authentication),
        'author' => new AuthorController($authorsTable, $jokesTable, $authentication, $emailVerification),
        'login' => new Login($authentication, new LoginThrottle($pdo)),
        'password' => new PasswordController($authorsTable, $resetsTable, $mailer),
        'category' => new CategoryController($categoriesTable, $jokesTable, $authentication),
        'admin' => new AdminController($jokesTable, $authorsTable, $categoriesTable, $authentication),
    ];

    $page = $controllers[$controllerName]->$action();
    $user = $authentication->getUser();
} catch (HttpError $e) {
    http_response_code($e->status);
    $page = page('Error ' . $e->status, 'error.html.php', [
        'status' => $e->status,
        'message' => $e->getMessage(),
    ]);
    if (isset($authentication)) {
        $user = $authentication->getUser();
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $page = page('Database error', 'error.html.php', [
        'status' => 500,
        'message' => 'A database error occurred. Check includes/DatabaseConnection.php and that the database has been imported.',
    ]);
}

function activeMenu(): string
{
    $controller = is_string($_GET['controller'] ?? null) ? $_GET['controller'] : 'joke';
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

    switch ($controller) {
        case 'joke':
            if ($action === 'edit') {
                return empty($_GET['id']) && empty($_POST['id']) ? 'add' : 'list';
            }
            return $action === 'home' ? 'home' : 'list';
        case 'author':
            return in_array($action, ['list', 'edit', 'ban', 'delete'], true) ? 'admin' : 'register';
        case 'category':
        case 'admin':
            return 'admin';
        case 'login':
        case 'password':
            return 'login';
        default:
            return '';
    }
}

$output = loadTemplate($page['template'], $page['variables']);

echo loadTemplate('layout.html.php', [
    'title' => $page['title'],
    'output' => $output,
    'user' => $user,
    'isAdmin' => $user !== null && $user['role'] === 'admin',
    'menu' => activeMenu(),
    'flash' => takeFlash(),
]);
