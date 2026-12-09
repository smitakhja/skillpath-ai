<?php
/**
 * SkillPath AI — Session, Authentication, CSRF & Formatting Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape text safely for HTML output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return the currently logged-in user row from session or null.
 */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $pdo  = get_pdo();
    $stmt = $pdo->prepare('SELECT id, full_name, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $user;
}

/**
 * Redirect to a path inside the application and stop execution.
 */
function redirect_to(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Ensure the visitor is logged in; otherwise redirect to login.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Please log in to continue.');
        redirect_to('login.php');
    }
    return $user;
}

/**
 * Ensure the visitor is logged in with the required role ('student' or 'admin').
 */
function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        set_flash('error', 'You do not have permission to access that section.');
        $fallback = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php';
        redirect_to($fallback);
    }
    return $user;
}

/**
 * Get or generate the per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field inside any POST form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify submitted CSRF token and abort cleanly on mismatch.
 */
function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected  = (string) ($_SESSION['csrf_token'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        set_flash('error', 'Security verification expired. Please try submitting the form again.');
        $referer = $_SERVER['REQUEST_URI'] ?? app_url('index.php');
        header('Location: ' . $referer);
        exit;
    }
}

/**
 * Store a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Convert a skill level string to an integer rank (1..3).
 */
function skill_level_rank(string $level): int
{
    return match ($level) {
        'Advanced'     => 3,
        'Intermediate' => 2,
        default        => 1,
    };
}

/**
 * Convert a skill title into a clean URL-safe slug.
 */
function make_slug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'item-' . time();
}

/**
 * Validate an external URL (only allows http/https to prevent javascript: XSS).
 */
function safe_external_url(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    return $url;
}
