<?php
include('../connection/connection.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

verifyCsrf(false, '../index.php', $conn);

$email = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    $_SESSION['notification'] = 'Please fill in all fields.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

if (!$db) {
    $_SESSION['notification'] = 'Database connection is not initialized properly.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

try {
    $user = $db->fetchRow('SELECT * FROM mst_user WHERE email = ? LIMIT 1', [$email]);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Login service temporarily unavailable.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../index.php');
    exit();
}

if ($user && password_verify($password, $user['password'])) {
    if ((int)($user['is_active'] ?? 0) !== 1) {
        $_SESSION['notification'] = 'Your account is inactive. Please contact the administrator.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../index.php');
        exit();
    }

    // Prevent session fixation
    session_regenerate_id(true);
    csrfToken(true);

    $_SESSION['user_id'] = (int)$user['id_user'];
    $_SESSION['username'] = $user['nama'];
    $_SESSION['level'] = $user['level'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = (int)$user['role_id'];
    $_SESSION['status'] = 'login';
    $_SESSION['image'] = $user['image'];
    $_SESSION['notification'] = 'Welcome, ' . $_SESSION['username'] . '! You are logged in as ' . $_SESSION['level'] . '.';
    $_SESSION['notification_type'] = 'info';

    header('Location: ../dashboard.php');
    exit();
}

$_SESSION['notification'] = 'Username or password is incorrect.';
$_SESSION['notification_type'] = 'error';
header('Location: ../index.php');
exit();
