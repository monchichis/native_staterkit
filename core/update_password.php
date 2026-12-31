<?php
include('../connection/connection.php');

requireLogin('../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../profile.php');
    exit();
}

verifyCsrf(false, '../profile.php', $conn);

$old_password = (string)($_POST['old_password'] ?? '');
$new_password = (string)($_POST['new_password'] ?? '');
$confirm_new_password = (string)($_POST['confirm_new_password'] ?? '');

if ($old_password === '' || $new_password === '' || $confirm_new_password === '') {
    $_SESSION['notification'] = 'All password fields are required.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

if (strlen($new_password) < 6) {
    $_SESSION['notification'] = 'New password must be at least 6 characters long.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

if ($old_password === $new_password) {
    $_SESSION['notification'] = 'New password cannot be the same as the old password.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

if ($new_password !== $confirm_new_password) {
    $_SESSION['notification'] = 'Password confirmation does not match.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

try {
    $user = $db->fetchRow('SELECT password FROM mst_user WHERE id_user = ? LIMIT 1', [$user_id]);
    if (!$user || !password_verify($old_password, $user['password'])) {
        $_SESSION['notification'] = 'Current password is incorrect.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../profile.php');
        exit();
    }

    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $db->update('mst_user', ['password' => $password_hash], 'id_user = ?', [$user_id]);

    $_SESSION['notification'] = 'Password updated successfully.';
    $_SESSION['notification_type'] = 'success';
    header('Location: ../dashboard.php');
    exit();
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating password.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../profile.php');
    exit();
}
