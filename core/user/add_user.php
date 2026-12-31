<?php
include('../../connection/connection.php');

requirePermission($conn, 'user', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../user.php');
    exit();
}

verifyCsrf(false, '../../user.php', $conn);

$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$role_id = (int)($_POST['role'] ?? 0);
$raw_password = (string)($_POST['password'] ?? '');

if ($nama === '' || $email === '' || $raw_password === '' || $role_id <= 0) {
    $_SESSION['notification'] = 'All fields are required.';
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

if (strlen($raw_password) < 6) {
    $_SESSION['notification'] = 'Password must be at least 6 characters long.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../user.php');
    exit();
}

try {
    if ($role_id === 1) {
        $_SESSION['notification'] = 'Cannot assign SuperAdmin role through this form.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    $roleData = $db->fetchRow('SELECT role FROM user_role WHERE id = ? LIMIT 1', [$role_id]);
    if (!$roleData || $roleData['role'] === 'SuperAdmin') {
        $_SESSION['notification'] = 'Invalid role selected.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    $existing = $db->fetchRow('SELECT id_user FROM mst_user WHERE email = ? LIMIT 1', [$email]);
    if ($existing) {
        $_SESSION['notification'] = 'Email address is already registered.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../user.php');
        exit();
    }

    $db->insert('mst_user', [
        'nama' => $nama,
        'nik' => uniqid(),
        'email' => $email,
        'password' => password_hash($raw_password, PASSWORD_DEFAULT),
        'level' => $roleData['role'],
        'date_created' => date('Y-m-d'),
        'image' => 'default.png',
        'is_active' => 1,
        'role_id' => $role_id,
    ]);

    $_SESSION['notification'] = 'User added successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error adding user.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../user.php');
exit();
