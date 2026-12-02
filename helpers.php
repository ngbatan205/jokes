<?php
declare(strict_types=1);

class HttpError extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function loadTemplate(string $templateFileName, array $variables = []): string
{
    extract($variables, EXTR_SKIP);
    ob_start();
    include __DIR__ . '/../templates/' . $templateFileName;
    return (string) ob_get_clean();
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrfToken()) . '">';
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        throw new HttpError(405, 'This action only accepts POST requests.');
    }

    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        throw new HttpError(403, 'The form has expired. Please go back, refresh the page and try again.');
    }
}

function positiveInt($value, string $name = 'ID'): int
{
    if ((!is_string($value) && !is_int($value)) ||
        filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        throw new HttpError(400, 'Invalid ' . $name . '.');
    }
    return (int) $value;
}

function postText(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        throw new HttpError(400, 'Invalid form data.');
    }
    return trim($value);
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function takeFlash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_string($message) ? $message : null;
}

function page(string $title, string $template, array $variables = []): array
{
    return ['title' => $title, 'template' => $template, 'variables' => $variables];
}

function emailToken($value): string
{
    if (!is_string($value) || preg_match('/\A[a-f0-9]{64}\z/', $value) !== 1) {
        throw new HttpError(400, 'This link is invalid or has expired.');
    }
    return $value;
}

function postGroup(string $group): array
{
    $data = $_POST[$group] ?? [];
    if (!is_array($data)) {
        throw new HttpError(400, 'Invalid form data.');
    }
    foreach ($data as $value) {
        if (!is_string($value)) {
            throw new HttpError(400, 'Invalid form data.');
        }
    }
    return $data;
}

function fieldAttributes(array $errors, string $field, string $hintId = ''): string
{
    $ids = trim((isset($errors[$field]) ? $field . '-error ' : '') . $hintId);
    $attributes = $ids === '' ? '' : ' aria-describedby="' . h($ids) . '"';
    return isset($errors[$field]) ? ' aria-invalid="true"' . $attributes : $attributes;
}

function fieldError(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field-error" id="' . h($field) . '-error">' . h($errors[$field]) . '</p>';
}

function basePath(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    }
    return $base;
}

function friendlyUrls(): bool
{
    return !empty($_SERVER['FRIENDLY_URLS']) || !empty($_SERVER['REDIRECT_FRIENDLY_URLS']);
}

function url(string $controller, string $action, array $params = []): string
{
    $params = array_filter($params, static function ($value) {
        return $value !== null && $value !== '';
    });

    if (!friendlyUrls()) {
        return basePath() . 'index.php?' . http_build_query(['controller' => $controller, 'action' => $action] + $params);
    }

    $path = basePath() . rawurlencode($controller) . '/' . rawurlencode($action);
    if (isset($params['id'])) {
        $path .= '/' . rawurlencode((string) $params['id']);
        unset($params['id']);
    }
    return $params === [] ? $path : $path . '?' . http_build_query($params);
}

function asset(string $path): string
{
    return basePath() . ltrim($path, '/');
}

function absoluteUrl(string $path): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (preg_match('/\A[A-Za-z0-9.\-]+(:\d+)?\z/', $host) !== 1) {
        $host = 'localhost';
    }
    return $scheme . '://' . $host . $path;
}

function routeFields(string $controller, string $action): string
{
    if (friendlyUrls()) {
        return '';
    }
    return '<input type="hidden" name="controller" value="' . h($controller) . '">'
        . '<input type="hidden" name="action" value="' . h($action) . '">';
}
