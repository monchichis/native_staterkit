<?php
include('../../connection/connection.php');

requirePermission($conn, 'access_menu', 'create', '../../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['notification'] = 'Invalid request.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../access_menu.php');
    exit();
}

verifyCsrf(false, '../../access_menu.php', $conn);

$role_ids = isset($_POST['role_id']) && is_array($_POST['role_id']) ? $_POST['role_id'] : [];
$menu_ids = isset($_POST['menu_id']) && is_array($_POST['menu_id']) ? $_POST['menu_id'] : [];

$role_ids = array_values(array_filter(array_map('intval', $role_ids), function ($id) { return $id > 1; }));
$menu_ids = array_values(array_filter(array_map('intval', $menu_ids), function ($id) { return $id > 0; }));

if (empty($role_ids) || empty($menu_ids)) {
    $_SESSION['notification'] = 'Please select at least one role and one menu.';
    $_SESSION['notification_type'] = 'error';
    header('Location: ../../access_menu.php');
    exit();
}

$conn->begin_transaction();

try {
    $stmtAccess = $conn->prepare('INSERT IGNORE INTO user_access_menu (role_id, menu_id) VALUES (?, ?)');
    $stmtPerm = $conn->prepare(
        'INSERT INTO role_permissions (role_id, module_name, can_view, can_create, can_update, can_delete)
         VALUES (?, ?, 1, 0, 0, 0)
         ON DUPLICATE KEY UPDATE can_view = 1'
    );
    $stmtSub = $conn->prepare('SELECT title FROM user_sub_menu WHERE menu_id = ? AND is_active = 1');
    $stmtMenu = $conn->prepare('SELECT menu FROM user_menu WHERE id = ? LIMIT 1');

    foreach ($menu_ids as $menu_id) {
        // Resolve module slugs for this menu
        $moduleSlugs = [];
        $stmtSub->bind_param('i', $menu_id);
        $stmtSub->execute();
        $resSub = $stmtSub->get_result();
        if ($resSub) {
            while ($sub = $resSub->fetch_assoc()) {
                $slug = normalizeModuleName($sub['title']);
                if ($slug !== '') {
                    $moduleSlugs[] = $slug;
                }
            }
            $resSub->free();
        }

        if (empty($moduleSlugs)) {
            $stmtMenu->bind_param('i', $menu_id);
            $stmtMenu->execute();
            $resMenu = $stmtMenu->get_result();
            if ($resMenu && ($mRow = $resMenu->fetch_assoc())) {
                $slug = normalizeModuleName($mRow['menu']);
                if ($slug !== '') {
                    $moduleSlugs[] = $slug;
                }
            }
            if ($resMenu) {
                $resMenu->free();
            }
        }

        foreach ($role_ids as $role_id) {
            $stmtAccess->bind_param('ii', $role_id, $menu_id);
            $stmtAccess->execute();

            // Grant view permission automatically so menu appears immediately in sidebar
            foreach ($moduleSlugs as $slug) {
                $stmtPerm->bind_param('is', $role_id, $slug);
                $stmtPerm->execute();
            }
        }
    }

    $stmtSub->close();
    $stmtMenu->close();
    $stmtAccess->close();
    $stmtPerm->close();
    $conn->commit();

    $_SESSION['notification'] = 'Access menu added and view permissions granted.';
    $_SESSION['notification_type'] = 'success';
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Add access menu error: ' . $e->getMessage());
    $_SESSION['notification'] = 'Error adding access menu.';
    $_SESSION['notification_type'] = 'error';
}

header('Location: ../../access_menu.php');
exit();
