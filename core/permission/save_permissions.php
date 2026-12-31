<?php
/**
 * Save permissions for a specific role and automatically sync user_access_menu
 */
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method']);
    exit();
}

$roleId = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;
$permissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

if ($roleId <= 0) {
    echo json_encode(['error' => 'Invalid role ID']);
    exit();
}

if ($roleId === 1) {
    echo json_encode(['error' => 'SuperAdmin permissions cannot be modified']);
    exit();
}

$conn->begin_transaction();

try {
    // 1. Replace role_permissions for this role
    $stmtDel = $conn->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $stmtDel->bind_param("i", $roleId);
    $stmtDel->execute();
    $stmtDel->close();

    $stmtIns = $conn->prepare("INSERT INTO role_permissions (role_id, module_name, can_view, can_create, can_update, can_delete) VALUES (?, ?, ?, ?, ?, ?)");

    $viewableModules = [];
    foreach ($permissions as $module => $perms) {
        if (!is_array($perms)) {
            continue;
        }
        $moduleKey = normalizeModuleName($module);
        if ($moduleKey === '') {
            continue;
        }

        $canCreate = !empty($perms['create']) ? 1 : 0;
        $canUpdate = !empty($perms['update']) ? 1 : 0;
        $canDelete = !empty($perms['delete']) ? 1 : 0;
        $canView = (!empty($perms['view']) || $canCreate || $canUpdate || $canDelete) ? 1 : 0;

        if ($canView || $canCreate || $canUpdate || $canDelete) {
            $stmtIns->bind_param("isiiii", $roleId, $moduleKey, $canView, $canCreate, $canUpdate, $canDelete);
            $stmtIns->execute();
            if ($canView) {
                $viewableModules[$moduleKey] = true;
            }
        }
    }
    $stmtIns->close();

    // 2. Sync user_access_menu automatically based on granted view permissions
    $menuIdsToGrant = [];

    $resMenus = $conn->query(
        "SELECT um.id AS menu_id, um.menu, usm.title AS submenu_title
         FROM user_menu um
         LEFT JOIN user_sub_menu usm ON usm.menu_id = um.id AND usm.is_active = 1"
    );
    if ($resMenus) {
        while ($row = $resMenus->fetch_assoc()) {
            $menuId = (int)$row['menu_id'];
            if (!empty($row['submenu_title'])) {
                $subSlug = normalizeModuleName($row['submenu_title']);
                if (isset($viewableModules[$subSlug])) {
                    $menuIdsToGrant[$menuId] = true;
                }
            } else {
                $menuSlug = normalizeModuleName($row['menu']);
                if (isset($viewableModules[$menuSlug])) {
                    $menuIdsToGrant[$menuId] = true;
                }
            }
        }
        $resMenus->free();
    }

    // Clear existing user_access_menu for this role and insert synced entries
    $stmtDelAccess = $conn->prepare("DELETE FROM user_access_menu WHERE role_id = ?");
    $stmtDelAccess->bind_param("i", $roleId);
    $stmtDelAccess->execute();
    $stmtDelAccess->close();

    if (!empty($menuIdsToGrant)) {
        $stmtInsAccess = $conn->prepare("INSERT IGNORE INTO user_access_menu (role_id, menu_id) VALUES (?, ?)");
        foreach (array_keys($menuIdsToGrant) as $menuId) {
            $stmtInsAccess->bind_param("ii", $roleId, $menuId);
            $stmtInsAccess->execute();
        }
        $stmtInsAccess->close();
    }

    $conn->commit();
    echo json_encode([
        'success' => true,
        'message' => 'Permissions saved and menu access synchronized successfully.',
        'granted_menus' => count($menuIdsToGrant),
        'granted_modules' => count($viewableModules),
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Save permissions error: ' . $e->getMessage());
    echo json_encode(['error' => 'Failed to save permissions.']);
}
