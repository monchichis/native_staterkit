<?php
/**
 * Get permissions for a specific role
 * Returns JSON with module permissions
 */
include('../../connection/connection.php');

header('Content-Type: application/json');

requireSuperAdmin('../../dashboard.php', true);

$roleId = isset($_GET['role_id']) ? (int)$_GET['role_id'] : 0;
if ($roleId <= 0) {
    echo json_encode(['error' => 'Invalid role ID']);
    exit();
}

$permissions = [];

$stmt = $conn->prepare("SELECT module_name, can_view, can_create, can_update, can_delete FROM role_permissions WHERE role_id = ?");
$stmt->bind_param("i", $roleId);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $permissions[strtolower(trim($row['module_name']))] = [
            'view' => (bool)$row['can_view'],
            'create' => (bool)$row['can_create'],
            'update' => (bool)$row['can_update'],
            'delete' => (bool)$row['can_delete']
        ];
    }
    $result->free();
}

$stmt->close();

echo json_encode(['success' => true, 'permissions' => $permissions]);
