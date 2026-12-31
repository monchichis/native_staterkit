<?php
include('../../connection/connection.php');

requirePermission($conn, 'menu_submenu', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../menu-submenu.php');
    exit();
}

verifyCsrf(false, '../../menu-submenu.php', $conn);

$menu_id = (int)($_POST['menu_id'] ?? 0);
$submenu = trim($_POST['submenu'] ?? '');

if ($menu_id <= 0 || $submenu === '') {
    $_SESSION['notification'] = 'Semua kolom harus diisi.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../menu-submenu.php');
    exit();
}

try {
    $menuExists = $db->fetchRow('SELECT id FROM user_menu WHERE id = ? LIMIT 1', [$menu_id]);
    if (!$menuExists) {
        $_SESSION['notification'] = 'Parent menu not found.';
        $_SESSION['notification_type'] = 'error';
        header('Location: ../../menu-submenu.php');
        exit();
    }

    $db->insert('user_sub_menu', [
        'menu_id' => $menu_id,
        'title' => $submenu,
        'is_active' => 1,
    ]);
    $_SESSION['notification'] = 'Submenu berhasil ditambahkan.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error adding submenu.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../menu-submenu.php');
exit();
