<?php
include('../../connection/connection.php');

requirePermission($conn, 'menu_submenu', 'update', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../menu-submenu.php');
    exit();
}

verifyCsrf(false, '../../menu-submenu.php', $conn);

$id_submenu = (int)($_POST['id'] ?? 0);
$menu_id = (int)($_POST['menu_id'] ?? 0);
$title = trim($_POST['title'] ?? '');

if ($id_submenu <= 0 || $title === '') {
    $_SESSION['notification'] = 'Invalid submenu data.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../menu-submenu.php');
    exit();
}

try {
    $updateData = ['title' => $title];
    if ($menu_id > 0) {
        $menuExists = $db->fetchRow('SELECT id FROM user_menu WHERE id = ? LIMIT 1', [$menu_id]);
        if ($menuExists) {
            $updateData['menu_id'] = $menu_id;
        }
    }

    $db->update('user_sub_menu', $updateData, 'id = ?', [$id_submenu]);
    $_SESSION['notification'] = 'Submenu updated successfully.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error updating submenu.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../menu-submenu.php');
exit();
