<?php
include('../../connection/connection.php');

requirePermission($conn, 'menu_submenu', 'update', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../menu-submenu.php');
    exit();
}

verifyCsrf(false, '../../menu-submenu.php', $conn);

$id_menu = (int)($_POST['id_menu'] ?? 0);
$menu = trim($_POST['menu'] ?? '');
$icon = trim($_POST['icon'] ?? '');

if ($id_menu <= 0 || $menu === '' || $icon === '') {
    $_SESSION['notification'] = 'Semua kolom harus diisi.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../menu-submenu.php');
    exit();
}

try {
    $db->update('user_menu', ['menu' => $menu, 'icon' => $icon], 'id = ?', [$id_menu]);
    $_SESSION['notification'] = 'Menu updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating menu.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../menu-submenu.php');
exit();
