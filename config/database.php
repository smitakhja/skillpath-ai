<?php
/**
 * SkillPath AI — PDO Database Connection Helper
 *
 * Uses PHP Data Objects (PDO) with UTF-8 encoding, exception mode,
 * and native prepared statements for SQL injection protection.
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Returns a shared PDO instance for the `skillpath_ai` database.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error | SkillPath AI</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#F7F6F2;color:#171C28;padding:2rem;line-height:1.6}';
        echo '.box{max-width:640px;margin:3rem auto;padding:1.5rem;border:1px solid #C92463;border-radius:12px;background:#FFFFFF}';
        echo 'code{color:#0B7A6F;font-weight:600}</style></head><body><div class="box">';
        echo '<h1>Database Connection Required</h1>';
        echo '<p>SkillPath AI could not connect to the MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>';
        echo '<p>Please ensure MySQL is running in XAMPP and import <code>database/skillpath_ai.sql</code> via phpMyAdmin.</p>';
        echo '</div></body></html>';
        exit;
    }
}
