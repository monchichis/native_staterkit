<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'list_role', 'delete', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$id_role = (int)($_POST['id'] ?? 0);
if ($id_role <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Role ID.']);
    exit();
}

if ($id_role === 1) {
    echo json_encode(['status' => 'error', 'message' => 'SuperAdmin role cannot be deleted.']);
    exit();
}

try {
    $userCountRow = $db->fetchRow('SELECT COUNT(*) AS total FROM mst_user WHERE role_id = ?', [$id_role]);
    if ($userCountRow && (int)$userCountRow['total'] > 0) {
        $_SESSION['notification'] = 'Cannot delete role: it is still assigned to existing users.';
        $_SESSION['notification_type'] = 'error';
        echo json_encode(['status' => 'error', 'message' => 'Role is still assigned to existing users.']);
        exit();
    }

    $db->delete('user_role', 'id = ?', [$id_role]);
    $_SESSION['notification'] = 'Role deleted successfully.';
    $_SESSION['notification_type'] = 'success';
    echo json_encode(['status' => 'success', 'message' => 'Role deleted successfully.']);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error deleting role.';
    $_SESSION['notification_type'] = 'error';
    echo json_encode(['status' => 'error', 'message' => 'Error deleting role.']);
}
exit();
