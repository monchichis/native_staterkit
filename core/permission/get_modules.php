<?php
/**
 * Get available modules for permission assignment
 * Returns structured JSON with module slug, display name, group, and type.
 */
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);

if (!($conn instanceof mysqli)) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

$modulesMap = [];

$addModule = function ($rawName, $display, $group, $type) use (&$modulesMap) {
    $slug = normalizeModuleName($rawName);
    if ($slug === '' || isset($modulesMap[$slug])) {
        return;
    }
    $modulesMap[$slug] = [
        'name' => $slug,
        'display' => $display,
        'group' => $group,
        'type' => $type,
    ];
};

// 1. Delegatable System Modules
$systemModules = [
    ['name' => 'user', 'display' => 'User Management'],
    ['name' => 'list_role', 'display' => 'Role Management'],
    ['name' => 'menu_submenu', 'display' => 'Menu & Submenu Management'],
    ['name' => 'access_menu', 'display' => 'Access Menu Management'],
];
foreach ($systemModules as $sm) {
    $addModule($sm['name'], $sm['display'], 'System', 'system');
}

// 2. Active Submenus (with parent menu group)
$result = $conn->query(
    "SELECT usm.title AS display_name, um.menu AS parent_menu
     FROM user_sub_menu usm
     JOIN user_menu um ON um.id = usm.menu_id
     WHERE usm.is_active = 1
     ORDER BY um.menu, usm.title"
);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $addModule($row['display_name'], $row['display_name'], $row['parent_menu'], 'submenu');
    }
    $result->free();
}

// 3. Standalone Menus (no active submenu)
$result = $conn->query(
    "SELECT um.menu AS display_name
     FROM user_menu um
     WHERE NOT EXISTS (
         SELECT 1 FROM user_sub_menu usm WHERE usm.menu_id = um.id AND usm.is_active = 1
     )
     ORDER BY um.menu"
);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $addModule($row['display_name'], $row['display_name'], 'Standalone Menu', 'menu');
    }
    $result->free();
}

// 4. Modules from CRUD Generator history
$crudHistoryExists = @$conn->query("SHOW TABLES LIKE 'crud_history'");
if ($crudHistoryExists instanceof mysqli_result && $crudHistoryExists->num_rows > 0) {
    $crudHistoryExists->free();
    $result = $conn->query("SELECT file_name, module_title FROM crud_history ORDER BY module_title");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $addModule($row['file_name'], $row['module_title'], 'CRUD Module', 'crud');
        }
        $result->free();
    }
}

// 5. Any custom modules already saved in role_permissions
$result = $conn->query("SELECT DISTINCT module_name FROM role_permissions ORDER BY module_name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $slug = normalizeModuleName($row['module_name']);
        $addModule($slug, ucwords(str_replace('_', ' ', $slug)), 'Custom', 'custom');
    }
    $result->free();
}

echo json_encode(['success' => true, 'modules' => array_values($modulesMap)]);
