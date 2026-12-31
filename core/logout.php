<?php
include('../connection/connection.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf(false, '../dashboard.php', $conn);
} else {
    // Require POST for logout when CSRF protection is enabled
    if (isCsrfEnabled($conn)) {
        $_SESSION['notification'] = 'Please use the Logout button to sign out safely.';
        $_SESSION['notification_type'] = 'warning';
        header('Location: ../dashboard.php');
        exit();
    }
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

header('Location: ../index.php');
exit();
