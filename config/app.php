<?php
/**
 * SkillPath AI — Application Configuration
 * Tagline: Your Skills. Your Future. Your Path.
 *
 * Beginner-friendly Core PHP configuration file.
 * Auto-detects BASE_URL so the project works in any XAMPP htdocs subfolder
 * or directly under `php -S localhost:8000`.
 */

declare(strict_types=1);

define('APP_NAME', 'SkillPath AI');
define('APP_SUBTITLE', 'Smart Learning & Career Guidance System');
define('APP_TAGLINE', 'Your Skills. Your Future. Your Path.');

// Database connection settings (default XAMPP credentials)
define('DB_HOST', getenv('SKILLPATH_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SKILLPATH_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SKILLPATH_DB_NAME') ?: 'skillpath_ai');
define('DB_USER', getenv('SKILLPATH_DB_USER') ?: 'root');
define('DB_PASS', getenv('SKILLPATH_DB_PASS') !== false ? (string) getenv('SKILLPATH_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Optional AI Career Mentor configuration (works offline via rules if empty)
define('AI_API_KEY', getenv('SKILLPATH_AI_API_KEY') ?: '');
define('AI_API_ENDPOINT', getenv('SKILLPATH_AI_ENDPOINT') ?: 'https://api.openai.com/v1/chat/completions');
define('AI_MODEL', getenv('SKILLPATH_AI_MODEL') ?: 'gpt-4o-mini');

// Auto-detect base URL path relative to web server document root
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
$docRootRaw  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
$docRoot     = $docRootRaw ? str_replace('\\', '/', $docRootRaw) : '';

$detectedBase = '';
if ($docRoot !== '' && $projectRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
    $detectedBase = substr($projectRoot, strlen($docRoot));
}
define('BASE_URL', rtrim($detectedBase, '/'));

/**
 * Build a safe internal application URL that works in any XAMPP subfolder.
 */
function app_url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if (BASE_URL === '') {
        return '/' . $cleanPath;
    }
    return BASE_URL . '/' . $cleanPath;
}
