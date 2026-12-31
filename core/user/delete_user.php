<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'user', 'delete', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

$id_user = (int)($_POST['id_user'] ?? 0);
if ($id_user <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid User ID.']);
    exit();
}

if ($id_user === (int)$_SESSION['user_id']) {
    echo json_encode(['status' => 'error', 'message' => 'You cannot delete your own account.']);
    exit();
}

try {
    $target = $db->fetchRow('SELECT role_id FROM mst_user WHERE id_user = ? LIMIT 1', [$id_user]);
    if (!$target) {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit();
    }

    if ((int)$target['role_id'] === 1) {
        echo json_encode(['status' => 'error', 'message' => 'SuperAdmin account cannot be deleted.']);
        exit();
    }

    $db->delete('mst_user', 'id_user = ?', [$id_user]);
    $_SESSION['notification'] = 'User deleted successfully.';
    $_SESSION['notification_type'] = 'success';
    echo json_encode(['status' => 'success', 'message' => 'User deleted successfully.']);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error deleting user.';
    $_SESSION['notification_type'] = 'error';
    echo json_encode(['status' => 'error', 'message' => 'Error deleting user.']);
}
exit();
