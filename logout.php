<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    log_activity((int)$_SESSION['user_id'], null, 'USER_LOGOUT', 'User logged out');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

session_start();
set_flash('info', 'You have been logged out successfully.');
header('Location: ' . base_url('login.php'));
exit;
