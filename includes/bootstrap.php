<?php
/**
 * Shared setup for dashboard / CRUD pages.
 * Loads the database ($pdo), starts the session and defines helper functions.
 *
 * Expects config/db.php to create a PDO connection named $pdo
 * (with PDO::ERRMODE_EXCEPTION).
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/* ---------- Work out the site's base URL (e.g. /phpAssignment/) ---------- */
$__root   = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$__script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
$__rel    = (stripos($__script, $__root) === 0)
    ? substr($__script, strlen($__root))
    : '/' . basename($__script);
$__name   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$__base   = (strlen($__name) >= strlen($__rel)
    && strcasecmp(substr($__name, -strlen($__rel)), $__rel) === 0)
    ? substr($__name, 0, -strlen($__rel))
    : '';
define('BASE_URL', rtrim($__base, '/') . '/');

/* ---------- Small helpers ---------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit();
}

/* ---------- Flash messages ---------- */
function flash_set(string $type, string $message): void
{
    $_SESSION['app_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    $flash = $_SESSION['app_flash'] ?? null;
    unset($_SESSION['app_flash']);
    return $flash;
}

/* ---------- CSRF ---------- */
function app_csrf_token(): string
{
    if (empty($_SESSION['app_csrf'])) {
        $_SESSION['app_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['app_csrf'];
}

function app_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(app_csrf_token()) . '">';
}

function app_verify_csrf(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['app_csrf'])
        && hash_equals($_SESSION['app_csrf'], $token);
}

/* ---------- Authentication / authorization ---------- */
function current_user(): array
{
    return [
        'id'       => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? 'User',
        'role'     => $_SESSION['role'] ?? 'staff',
    ];
}

function is_admin(): bool
{
    return (($_SESSION['role'] ?? '') === 'admin');
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('auth/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash_set('danger', 'Only admins can open that page.');
        redirect('dashboard.php');
    }
}

/** Reject a POST request that has a missing/invalid CSRF token. */
function require_post_csrf(string $backTo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !app_verify_csrf($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Your session expired. Please try again.');
        redirect($backTo);
    }
}

/* ---------- Pagination ---------- */
function paginate_links(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav aria-label="Pages"><ul class="pagination pagination-sm mb-0 justify-content-end">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = http_build_query(array_merge($query, ['page' => $i]));
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . e($q) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}