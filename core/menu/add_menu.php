<?php
include('../../connection/connection.php');

requirePermission($conn, 'menu_submenu', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../menu-submenu.php');
    exit();
}

verifyCsrf(false, '../../menu-submenu.php', $conn);

$menu = trim($_POST['menu'] ?? '');
$icon = trim($_POST['icon'] ?? '');

if ($menu === '' || $icon === '') {
    $_SESSION['notification'] = 'Semua kolom harus diisi.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../menu-submenu.php');
    exit();
}

try {
    $db->insert('user_menu', [
        'menu' => $menu,
        'icon' => $icon,
    ]);
    $_SESSION['notification'] = 'Menu berhasil ditambahkan.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error adding menu.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../menu-submenu.php');
exit();
