<?php

declare(strict_types=1);

function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }

        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));

        if ($value !== '' && (
            ($value[0] === '"' && substr($value, -1) === '"') ||
            ($value[0] === "'" && substr($value, -1) === "'")
        )) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$key] = $value;
        if (function_exists('putenv')) {
            putenv($key . '=' . $value);
        }
    }
}

load_env_file(dirname(__DIR__) . '/.env');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$secureCookie = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function env_value(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false) {
        return $_ENV[$key] ?? $default;
    }

    return $value;
}

function app_config(string $key)
{
    static $config = null;

    if ($config === null) {
        $config = [
            'app' => [
                'env' => env_value('APP_ENV', 'production'),
                'url' => rtrim((string) env_value('APP_URL', ''), '/'),
                'setup_token' => (string) env_value('APP_SETUP_TOKEN', ''),
            ],
            'database' => [
                'host' => env_value('DB_HOST', '127.0.0.1'),
                'port' => env_value('DB_PORT', '3306'),
                'database' => env_value('DB_DATABASE', ''),
                'username' => env_value('DB_USERNAME', ''),
                'password' => env_value('DB_PASSWORD', ''),
            ],
        ];
    }

    $segments = explode('.', $key);
    $value = $config;
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return null;
        }
        $value = $value[$segment];
    }

    return $value;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url_path(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($script));
    return $dir === '/' ? '' : rtrim($dir, '/');
}

function path_to(string $path): string
{
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }

    $path = '/' . ltrim($path, '/');
    return base_url_path() . $path;
}

function absolute_url(string $path): string
{
    $configured = (string) app_config('app.url');
    if ($configured !== '') {
        return $configured . '/' . ltrim($path, '/');
    }

    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . path_to($path);
}

function redirect_to(string $path): void
{
    header('Location: ' . path_to($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        echo 'CSRF token mismatch.';
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_user_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        flash('error', '请先登录管理员账号。');
        redirect_to('/admin/login');
    }
}

function view(string $template, array $data = []): void
{
    $viewFile = __DIR__ . '/Views/' . $template . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found: ' . $template);
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    $flashes = pull_flashes();
    require __DIR__ . '/Views/layout.php';
}

function random_token(int $bytes = 18): string
{
    return bin2hex(random_bytes($bytes));
}

function parse_amount_to_cent(string $value): int
{
    $normalized = str_replace(',', '', trim($value));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
        throw new InvalidArgumentException('金额格式不正确，请输入正数，最多两位小数。');
    }

    $parts = explode('.', $normalized, 2);
    $yuan = (int) $parts[0];
    $cent = isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0;
    $amount = $yuan * 100 + $cent;

    if ($amount <= 0) {
        throw new InvalidArgumentException('金额必须大于 0。');
    }

    return $amount;
}

function money(int $cent): string
{
    $sign = $cent < 0 ? '-' : '';
    $absolute = abs($cent);
    return $sign . '¥' . number_format($absolute / 100, 2);
}

function decimal_money(float $amount): string
{
    $sign = $amount < 0 ? '-' : '';
    return $sign . '¥' . number_format(abs($amount), 2);
}

function clean_text(string $value, string $label, int $maxLength): string
{
    $value = trim($value);
    if ($value === '') {
        throw new InvalidArgumentException($label . '不能为空。');
    }

    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException($label . '不能超过 ' . $maxLength . ' 个字符。');
    }

    return $value;
}
