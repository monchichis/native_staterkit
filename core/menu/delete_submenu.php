<?php
include('../../connection/connection.php');

header('Content-Type: application/json');

requirePermission($conn, 'menu_submenu', 'delete', '../../dashboard.php', true);
verifyCsrf(true, null, $conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$id_submenu = (int)($_POST['id_submenu'] ?? 0);
if ($id_submenu <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Submenu ID.']);
    exit();
}

try {
    $db->delete('user_sub_menu', 'id = ?', [$id_submenu]);
    $_SESSION['notification'] = 'Submenu deleted successfully.';
    $_SESSION['notification_type'] = 'success';
    echo json_encode(['status' => 'success', 'message' => 'Submenu deleted successfully.']);
} catch (Throwable $e) {
    $_SESSION['notification'] = 'Error deleting submenu.';
    $_SESSION['notification_type'] = 'error';
    echo json_encode(['status' => 'error', 'message' => 'Error deleting submenu.']);
}
exit();
