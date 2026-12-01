<?php
// Copy .env.example to .env and put private database and SMTP settings there.
function loadLocalEnv(): void {
    $envFile = __DIR__ . '/.env';
    if (!is_file($envFile)) return;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim(trim($value), "\"'");
        if ($name !== '' && getenv($name) === false) putenv($name . '=' . $value);
    }
}
loadLocalEnv();
function envValue(string $name, string $fallback = ''): string { $value = getenv($name); return $value === false ? $fallback : $value; }

define('DB_HOST', envValue('DB_HOST', 'localhost'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS'));
define('DB_NAME', envValue('DB_NAME', 'gamestore_db'));

define('SITE_NAME', 'A2SIL');
define('SITE_URL', rtrim(envValue('SITE_URL', 'http://localhost:8080/game-store'), '/'));
define('CURRENCY', ' DH');

define('MAIL_ENABLED', filter_var(envValue('MAIL_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN));
define('MAIL_HOST', envValue('MAIL_HOST'));
define('MAIL_PORT', (int)envValue('MAIL_PORT', '587'));
define('MAIL_USERNAME', envValue('MAIL_USERNAME'));
define('MAIL_PASSWORD', envValue('MAIL_PASSWORD'));
define('MAIL_FROM_ADDRESS', envValue('MAIL_FROM_ADDRESS', MAIL_USERNAME));
define('MAIL_FROM_NAME', envValue('MAIL_FROM_NAME', SITE_NAME));
define('APP_ALLOWED_ORIGINS', envValue('APP_ALLOWED_ORIGINS'));

define('ITEMS_PER_PAGE', 12);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            error_log('A2SIL database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Connexion à la base de données impossible.');
        }
    }
    return $pdo;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrfToken($token): bool {
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true, 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite'=>'Lax', 'path'=>'/']);
    session_start();
}
