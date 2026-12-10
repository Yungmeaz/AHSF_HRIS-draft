<?php

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity_logger.php';

// Record logout before clearing the session.
if (isset($_SESSION['user_id'])) {

    log_activity(
        $conn,
        'LOGOUT',
        'User successfully logged out of the HRIS.',
        $_SESSION['employee_id'] ?? null
    );

}

// Clear all session variables.
$_SESSION = [];

// Remove the session cookie.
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

// Destroy the session.
session_destroy();

// Return to the login page.
header('Location: login.php');
exit;

?>