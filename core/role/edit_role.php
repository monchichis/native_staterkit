<?php
include('../../connection/connection.php');

requirePermission($conn, 'list_role', 'update', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../list_role.php');
    exit();
}

verifyCsrf(false, '../../list_role.php', $conn);

$id_role = (int)($_POST['id'] ?? 0);
$nama_role = trim($_POST['role'] ?? '');

if ($id_role <= 0 || $nama_role === '') {
    $_SESSION['notification'] = 'Invalid role data.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../list_role.php');
    exit();
}

if ($id_role === 1) {
    $_SESSION['notification'] = 'SuperAdmin role cannot be modified.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../list_role.php');
    exit();
}

try {
    $db->update('user_role', ['role' => $nama_role], 'id = ?', [$id_role]);
    $_SESSION['notification'] = 'Role updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating role.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../list_role.php');
exit();
