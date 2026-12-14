<?php
/**
 * Authentication, Session & Security Helpers
 * Clear Scanner System
 */

require_once dirname(__DIR__) . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * HTML-escape output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the current CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if a user is logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Check if the logged-in user is an admin.
 */
function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['role'] ?? '') === 'admin');
}

/**
 * Get current logged-in user data from session.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id' => (int)$_SESSION['user_id'],
        'name'    => $_SESSION['name'] ?? '',
        'email'   => $_SESSION['email'] ?? '',
        'role'    => $_SESSION['role'] ?? 'user',
    ];
}

/**
 * Require an authenticated user; redirect to login otherwise.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Require an authenticated admin; redirect otherwise.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Access denied. Administrator privileges required.');
        header('Location: ' . base_url('user/dashboard.php'));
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
 * Retrieve and clear the flash message.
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
 * Log an action in scanning_history.
 */
function log_activity(int $userId, ?int $documentId, string $action, string $details = ''): void
{
    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO scanning_history (user_id, document_id, action, details) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $documentId, $action, $details]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}
