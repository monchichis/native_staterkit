<?php
include('../../connection/connection.php');

requirePermission($conn, 'list_role', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../list_role.php');
    exit();
}

verifyCsrf(false, '../../list_role.php', $conn);

$role = trim($_POST['role'] ?? '');
if ($role === '') {
    $_SESSION['notification'] = 'Role name is required.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../list_role.php');
    exit();
}

try {
    $existing = $db->fetchRow('SELECT id FROM user_role WHERE role = ? LIMIT 1', [$role]);
    if ($existing) {
        $_SESSION['notification'] = 'Role name already exists.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../list_role.php');
        exit();
    }

    $db->insert('user_role', ['role' => $role]);
    $_SESSION['notification'] = 'Role berhasil ditambahkan.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error adding role.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../list_role.php');
exit();
