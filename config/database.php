<?php
/**
 * Database Configuration & Connection (PDO)
 * Clear Scanner System
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'clear_scanner_db');
define('DB_USER', 'root');
define('DB_PASS', '123456');
define('DB_CHARSET', 'utf8mb4');

// Base paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DOC_PATH', ROOT_PATH . '/uploads/documents');
define('UPLOAD_PDF_PATH', ROOT_PATH . '/uploads/pdf');

/**
 * Dynamically determine the base URL relative to the web server root.
 */
function base_url(string $path = ''): string
{
    static $baseUrl = null;
    if ($baseUrl === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $docRoot    = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
        $rootDir    = str_replace('\\', '/', ROOT_PATH);

        if ($docRoot !== '' && str_starts_with(strtolower($rootDir), strtolower($docRoot))) {
            $baseUrl = substr($rootDir, strlen($docRoot));
        } else {
            // Fallback: detect /Clear_Scanner or /clear_scanner in script path
            $parts = explode('/', trim($scriptName, '/'));
            $baseUrl = isset($parts[0]) && $parts[0] !== '' ? '/' . $parts[0] : '';
        }
        $baseUrl = rtrim($baseUrl, '/');
    }

    $path = ltrim($path, '/');
    return $path !== '' ? $baseUrl . '/' . $path : ($baseUrl ?: '/');
}

/**
 * Get singleton PDO instance.
 */
function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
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
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection error. Please ensure MySQL is running and clear_scanner_db is imported.');
        }
    }
    return $pdo;
}

/**
 * Fetch a system setting value by name.
 */
function get_setting(string $name, string $default = ''): string
{
    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_name = ? LIMIT 1');
        $stmt->execute([$name]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}
