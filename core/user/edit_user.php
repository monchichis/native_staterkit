<?php
include('../../connection/connection.php');

requirePermission($conn, 'user', 'update', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../user.php');
    exit();
}

verifyCsrf(false, '../../user.php', $conn);

$id_user = (int)($_POST['id_user'] ?? 0);
$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($id_user <= 0 || $nama === '' || $email === '') {
    $_SESSION['notification'] = 'Invalid input data.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../user.php');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['notification'] = 'Invalid email format.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../user.php');
    exit();
}

try {
    $target = $db->fetchRow('SELECT role_id FROM mst_user WHERE id_user = ? LIMIT 1', [$id_user]);
    if (!$target) {
        $_SESSION['notification'] = 'User not found.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    if ((int)$target['role_id'] === 1) {
        $_SESSION['notification'] = 'SuperAdmin account cannot be modified here.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    $duplicate = $db->fetchRow('SELECT id_user FROM mst_user WHERE email = ? AND id_user != ? LIMIT 1', [$email, $id_user]);
    if ($duplicate) {
        $_SESSION['notification'] = 'Email address is already used by another account.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    $db->update('mst_user', ['nama' => $nama, 'email' => $email], 'id_user = ?', [$id_user]);
    $_SESSION['notification'] = 'User updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating user.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../user.php');
exit();
